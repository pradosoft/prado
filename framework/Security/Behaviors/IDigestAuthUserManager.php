<?php

/**
 * IDigestAuthUserManager interface file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security\Behaviors;

/**
 * IDigestAuthUserManager interface.
 *
 * A user manager implements this interface to indicate that it can supply
 * the HA1 digest token required by RFC 7616 Digest authentication. HA1 is
 * defined as `H(username ":" realm ":" password)`, where `H` is the negotiated
 * hash algorithm.
 *
 * Only user managers that store recoverable (plain-text) passwords or a
 * pre-computed HA1 can satisfy this contract. Implementations backed by
 * one-way hashes (MD5, bcrypt, Argon2) must return `null`.
 *
 * {@see \Prado\Security\Behaviors\THttpAuthBehavior} checks for this
 * interface before attempting Digest authentication; user managers that do
 * not implement it are silently skipped.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
interface IDigestAuthUserManager
{
	/**
	 * Computes the HA1 token for RFC 7616 Digest authentication.
	 *
	 * The token is `hash($algorithm, "$username:$realm:$password")` for
	 * plain-text credentials. Implementations that store a pre-computed HA1
	 * must verify that the stored value matches the supplied `$realm` and
	 * `$algorithm` before returning it.
	 *
	 * @param string $username the username from the `Authorization` header (original case)
	 * @param string $realm the realm advertised in the `WWW-Authenticate` challenge
	 * @param string $algorithm a PHP {@see hash()} algorithm name: `'sha256'` or `'md5'`
	 * @return ?string the hex HA1 token, or `null` when the user is unknown or
	 *   the implementation cannot produce HA1 for the given algorithm
	 */
	public function getDigestHa1(string $username, string $realm, string $algorithm): ?string;
}
