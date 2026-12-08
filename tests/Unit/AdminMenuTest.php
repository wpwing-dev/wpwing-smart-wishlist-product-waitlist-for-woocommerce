<?php
/**
 * Unit tests for AdminMenu plugin row documentation links.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPWing\WishlistWaitlist\Admin\AdminMenu;

class AdminMenuTest extends TestCase {

	public function test_add_doc_link_appends_user_manual_and_developer_docs_for_this_plugin(): void {
		$menu   = new AdminMenu();
		$links  = array( 'Version 1.5.1' );
		$result = $menu->add_doc_link( $links, plugin_basename( WPWING_WL_FILE ) );

		$this->assertCount( 3, $result );
		$this->assertStringContainsString( 'https://wpwing.com/docs/smart-wishlist-product-waitlist/', $result[1] );
		$this->assertStringContainsString( 'User Manual', $result[1] );
		$this->assertStringContainsString( 'https://wpwing.com/docs/smart-wishlist-product-waitlist/developer/', $result[2] );
		$this->assertStringContainsString( 'Developer Docs', $result[2] );
	}

	public function test_add_doc_link_ignores_other_plugins(): void {
		$menu   = new AdminMenu();
		$links  = array( 'Version 1.0.0' );
		$result = $menu->add_doc_link( $links, 'other-plugin/other-plugin.php' );

		$this->assertSame( $links, $result );
	}
}
