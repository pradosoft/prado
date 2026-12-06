<?php

/**
 * TCancellationToken class file.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\IO\Async;

use Prado\Exceptions\TCancelledException;
use Prado\Exceptions\TNotSupportedException;
use Prado\TComponent;

/**
 * TCancellationToken class.
 *
 * TCancellationToken carries a cooperative cancellation request to the code that waits.  A
 * token is {@see cancel() cancelled} once, by the holder or by a parent token it is linked
 * to.  Code that waits calls {@see throwIfCancelled()} at its checkpoints, or
 * {@see subscribe() subscribes} a callback; the {@see \Prado\IO\HttpClient\THttpClient}
 * handlers check the {@see \Prado\IO\HttpClient\THttpClientOption::TOKEN} token as a
 * transfer progresses.
 *
 * Cancellation raises {@see onCancel} with the {@see getReason() Reason}, a
 * {@see TCancelledException}, then calls the subscribers.  A subscriber added to a cancelled
 * token is called at once.
 *
 * ```php
 * $token = new TCancellationToken();
 * $child = new TCancellationToken(null, $token); // cancels when $token does
 * $token->cancel();
 * ```
 *
 * PRADO 4.3 has no event loop, so a token cannot time out there: a non-null timeout throws.
 * PRADO 4.4 adds the timeout and awaiting a token in `TFuture::await()`.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.3.3
 */
class TCancellationToken extends TComponent
{
	/** @var ?TCancelledException The reason, once cancelled. */
	private ?TCancelledException $_reason = null;

	/** @var array<string, \Closure> The subscribers, keyed by subscription id. */
	private array $_subscribers = [];

	/** @var int The next subscription id. */
	private int $_nextId = 1;

	/** @var array<int, array{0: TCancellationToken, 1: string}> The parent tokens and the subscriptions on them. */
	private array $_parents = [];

	/**
	 * Creates a token linked to optional parent tokens.  The timeout needs the event loop of
	 * PRADO 4.4, so on PRADO 4.3 it must be null.
	 * @param ?float $timeout Null; PRADO 4.4 accepts the seconds after which the token cancels itself.
	 * @param TCancellationToken ...$parents Tokens whose cancellation cancels this one.
	 * @throws TNotSupportedException When the timeout is not null.
	 */
	public function __construct(?float $timeout = null, TCancellationToken ...$parents)
	{
		if ($timeout !== null) {
			throw new TNotSupportedException('async_timeout_unsupported');
		}
		parent::__construct();
		foreach ($parents as $parent) {
			$this->linkTo($parent);
		}
	}

	/**
	 * Cancels the parent subscriptions.
	 */
	public function __destruct()
	{
		$this->detach();
		parent::__destruct();
	}

	/**
	 * Returns the seconds after construction at which the token cancels itself.  A PRADO 4.3
	 * token has no timeout.
	 * @return ?float Null; PRADO 4.4 returns the timeout given to the constructor.
	 */
	public function getTimeout(): ?float
	{
		return null;
	}

	/**
	 * Indicates whether the token is cancelled.
	 * @return bool Whether the token is cancelled.
	 */
	public function isCancelled(): bool
	{
		return $this->_reason !== null;
	}

	/**
	 * Returns the cancellation reason.
	 * @return ?TCancelledException The reason, or null while the token is live.
	 */
	public function getReason(): ?TCancelledException
	{
		return $this->_reason;
	}

	/**
	 * Throws the reason when the token is cancelled.
	 * @throws TCancelledException When the token is cancelled.
	 */
	public function throwIfCancelled(): void
	{
		if ($this->_reason !== null) {
			throw $this->_reason;
		}
	}

	/**
	 * Cancels the token.  A second call is ignored.
	 * @param ?\Throwable $reason The reason; a {@see TCancelledException} is used as is, any other
	 *   exception becomes the previous of a new one, and null gives the plain reason.
	 */
	public function cancel(?\Throwable $reason = null): void
	{
		if ($this->_reason !== null) {
			return;
		}
		if ($reason instanceof TCancelledException) {
			$this->_reason = $reason;
		} elseif ($reason !== null) {
			$this->_reason = new TCancelledException('async_cancelled', $reason);
		} else {
			$this->_reason = new TCancelledException('async_cancelled');
		}
		$this->detach();
		$this->onCancel($this->_reason);
		$subscribers = $this->_subscribers;
		$this->_subscribers = [];
		foreach ($subscribers as $subscriber) {
			$subscriber($this->_reason);
		}
	}

	/**
	 * Raised once when the token is cancelled.
	 * @param mixed $param The {@see TCancelledException} reason.
	 */
	public function onCancel(mixed $param): void
	{
		$this->raiseEvent('onCancel', $this, $param);
	}

	/**
	 * Registers a callback for the cancellation.  A cancelled token calls it at once.
	 * @param callable $callback Called as `(TCancelledException $reason)`.
	 * @return string The subscription id, for {@see unsubscribe()}.
	 */
	public function subscribe(callable $callback): string
	{
		$id = (string) $this->_nextId++;
		if ($this->_reason !== null) {
			$callback($this->_reason);
			return $id;
		}
		$this->_subscribers[$id] = $callback(...);
		return $id;
	}

	/**
	 * Removes a subscription.  An unknown id is ignored.
	 * @param string $id The subscription id.
	 */
	public function unsubscribe(string $id): void
	{
		unset($this->_subscribers[$id]);
	}

	/**
	 * Cancels this token when the parent is cancelled.  A cancelled parent cancels at once.
	 * @param TCancellationToken $parent The parent token.
	 */
	protected function linkTo(TCancellationToken $parent): void
	{
		$weak = \WeakReference::create($this);
		$id = $parent->subscribe(static function (TCancelledException $reason) use ($weak): void {
			$weak->get()?->cancel($reason);
		});
		if ($this->_reason === null) {
			$this->_parents[] = [$parent, $id];
		}
	}

	/**
	 * Cancels the parent subscriptions.
	 */
	private function detach(): void
	{
		foreach ($this->_parents as [$parent, $id]) {
			$parent->unsubscribe($id);
		}
		$this->_parents = [];
	}
}
