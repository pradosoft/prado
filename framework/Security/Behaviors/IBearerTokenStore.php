<?php

/**
 * IBearerTokenStore interface file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Behaviors;

use Prado\Security\IUser;

/**
 * IBearerTokenStore interface.
 *
 * Implementations validate opaque Bearer tokens presented in an
 * `Authorization: Bearer <token>` header. {@see THttpAuthBehavior}
 * consults the configured store when its `bearer` scheme is enabled.
 *
 * Implementations may back tokens with anything — a database row, JWT
 * verification, or an OAuth introspection endpoint — and are responsible
 * for both lookup and expiry. The behavior does not cache results across
 * requests.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
interface IBearerTokenStore
{
	/**
	 * Resolves an opaque token to an authenticated user.
	 *
	 * @param string $token the value following `Bearer ` in the `Authorization` header
	 * @return ?IUser the user the token represents, or `null` when the token is
	 *   not recognised, has expired, or has been revoked
	 */
	public function resolveToken(#[\SensitiveParameter] string $token): ?IUser;
}
