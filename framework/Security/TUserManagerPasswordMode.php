<?php

/**
 * TUserManager class
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Security;

/**
 * TUserManagerPasswordMode class.
 * TUserManagerPasswordMode defines the enumerable type for the possible modes
 * that user passwords can be specified for a {@see \Prado\Security\TUserManager}.
 *
 * The following enumerable values are defined:
 * - Clear: the password is in plain text
 * - MD5: the password is recorded as the MD5 hash value of the original password
 * - SHA1: the password is recorded as the SHA1 hash value of the original password
 * - sha256: the password is recorded as the SHA-256 hash value of the original password
 * - sha384: the password is recorded as the SHA-384 hash value of the original password
 * - sha512: the password is recorded as the SHA-512 hash value of the original password
 * - Bcrypt: the password is recorded as a bcrypt hash verified via {@see password_verify()}
 * - Argon2i: the password is recorded as an Argon2i hash verified via {@see password_verify()}
 * - Argon2id: the password is recorded as an Argon2id hash verified via {@see password_verify()}
 *
 * @author Qiang Xue <qiang.xue@gmail.com>
 * @since 3.0.4
 */
class TUserManagerPasswordMode extends \Prado\TEnumerable
{
	public const Clear = 'Clear';
	public const MD5 = 'MD5';
	public const SHA1 = 'SHA1';
	/** @since 4.4.0 */
	public const sha256 = 'sha256';
	/** @since 4.4.0 */
	public const sha384 = 'sha384';
	/** @since 4.4.0 */
	public const sha512 = 'sha512';
	/** @since 4.4.0 */
	public const Bcrypt = 'Bcrypt';
	/** @since 4.4.0 */
	public const Argon2i = 'Argon2i';
	/** @since 4.4.0 */
	public const Argon2id = 'Argon2id';
}
