<?php
/**
 * SaaS Core — tiny HTML-escaping helper so product views don't need
 * to remember raw htmlspecialchars() calls everywhere (replaces
 * WordPress's esc_html()/esc_attr() in the earlier attempt).
 */
namespace SaasCore\Support;

class Html {
	public static function e( ?string $value ): string {
		return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
	}
}
