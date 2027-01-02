<?php

/**
 * TMvcRoute class file
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @link https://github.com/pradosoft/prado
 * @license https://github.com/pradosoft/prado/blob/master/LICENSE
 */

namespace Prado\Web\Mvc;

/**
 * TMvcRoute class
 *
 * TMvcRoute is the PHP attribute that gives a {@see TController} method a URL of
 * its own. On a method it names the HTTP verbs and the URL pattern; on a class it
 * supplies the pattern prefix shared by the methods of the controller.
 * {@see TMvcService} compiles each declaration of a registered controller into a
 * {@see TMvcRoutePattern}.
 *
 * ```php
 * #[TMvcRoute(pattern: 'posts')]
 * class PostController extends TController
 * {
 *     #[TMvcRoute('GET')]
 *     public function actionIndex() { ... }                  // GET posts
 *
 *     #[TMvcRoute('GET', '{id:\d+}')]
 *     public function actionView(int $id) { ... }            // GET posts/{id}
 *
 *     #[TMvcRoute('GET,POST', '{id:\d+}/edit', name: 'post.edit')]
 *     public function actionEdit(int $id) { ... }            // GET or POST posts/{id}/edit
 * }
 * ```
 *
 * The pattern syntax, `$parameters`, `$query` and `$verbs` are those of
 * {@see \Prado\Web\Services\Rest\TRestRoute}. `$name` is the route name for
 * {@see TMvcService::constructUrl()}; it defaults to the controller ID and the
 * action ID joined by a dot, the name of the convention route of the same method.
 *
 * A method may carry the attribute more than once, one route each. A subclass
 * method without the attribute keeps the routes of the method it overrides.
 *
 * @author Brad Anderson <belisoful@icloud.com>
 * @since 4.4.0
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class TMvcRoute
{
	/**
	 * @param ?string $verbs HTTP verbs the method handles, `null` for every verb.
	 * @param string $pattern URL pattern relative to the class prefix, `''` for the prefix itself.
	 * @param array $parameters Placeholder constraints keyed by placeholder name.
	 * @param ?string $name Route name for reverse routing; `null` derives it from the controller and action IDs.
	 * @param array $query GET variable constraints keyed by variable name.
	 */
	public function __construct(
		public readonly ?string $verbs = null,
		public readonly string $pattern = '',
		public readonly array $parameters = [],
		public readonly ?string $name = null,
		public readonly array $query = [],
	) {
	}
}
