<?php
/**
 * @package Silvertrail
 */

declare(strict_types=1);

namespace Silvertrail\Core;

/**
 * What core needs from the CMS it runs in.
 */
interface Host {

	/**
	 * @param non-empty-string $hook
	 */
	public function filter( string $hook, mixed $value, mixed ...$args ): mixed;

	/**
	 * Whether anything listens on the hook, a filter or an action.
	 *
	 * @param non-empty-string $hook
	 */
	public function has_filter( string $hook ): bool;

	/**
	 * @param non-empty-string $hook
	 */
	public function action( string $hook, mixed ...$args ): void;

	public function option( string $name, mixed $fallback = null ): mixed;

	/**
	 * Keeps a value for option() across requests and deploys.
	 */
	public function save( string $name, mixed $value, bool $autoload ): void;

	/**
	 * The lowest consent revision, or 0. A site whose stored counter was lost sets its last one here,
	 * so visitors who chose under a higher one are still asked again when the services change.
	 */
	public function min_revision(): int;

	/**
	 * What the site sets in a config file, under the keys settings, texts (by locale), design, groups and services.
	 * It wins over the admin, and the hooks see it. WordPress has none, because its code is the filters.
	 *
	 * @return array<string, mixed>
	 */
	public function config(): array;

	/**
	 * The site's own design as tokens in CSS, and its background, text, accent and on-accent as colours
	 * where the host can resolve them. WordPress reads theme.json. A host without one returns two empty arrays.
	 *
	 * @return array{0: array<string, string>, 1: array<string, string>}
	 */
	public function design(): array;

	public function translate( string $text ): string;

	public function translate_plural( string $single, string $plural, int $number ): string;

	public function locale(): string;

	/**
	 * @template T
	 * @param callable(): T $callback
	 * @return T
	 */
	public function in_locale( string $locale, callable $callback ): mixed;

	public function html( string $text ): string;

	public function attr( string $text ): string;

	public function url( string $url ): string;

	/**
	 * Keeps only the allowed tags and attributes.
	 *
	 * @param array<string, array<string, bool>> $allowed
	 */
	public function kses( string $html, array $allowed ): string;

	/**
	 * @param PHP_URL_HOST|PHP_URL_PATH $component
	 */
	public function url_part( string $url, int $component ): ?string;

	public function cookie( string $name ): ?string;

	public function header( string $name ): ?string;

	/**
	 * Keeps the consent cookies of sites that share a host apart, such as a network's sites.
	 */
	public function cookie_suffix(): string;

	public function home_path(): string;

	public function privacy_url(): string;

	public function scanning(): bool;

	/**
	 * The site's own copy of one of the files, or ''.
	 *
	 * @param list<string> $names
	 */
	public function file( array $names ): string;

	/**
	 * @param array<string, mixed> $args
	 */
	public function render( string $template, array $args ): string;

	public function wrong( string $source, string $message ): void;

	public function ready(): bool;
}
