<?php
/**
 * The plugin must capture the click id Affilync puts on the landing URL.
 *
 * The click tracker appends the click id as `afclid` (on /c/ links, and on the
 * /r/{affiliate_code}/{slug} links affiliates share since
 * affilync-click-tracker #37). The plugin captured only click / click_id, so
 * an order that came through an Affilync link reached the conversion tracker
 * with no click id (backlog B67, 2026-12-03).
 *
 * `afclid` is Affilync's own parameter, so it is captured even on a store
 * whose saved "track URL params" setting predates it.
 *
 * @package Affilync_WooCommerce
 */

use PHPUnit\Framework\TestCase;

/**
 * afclid capture test case.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class Test_Capture_Afclid extends TestCase {

    const CLICK = '3f2b8c1e-5d4a-4e6f-9a7b-1c2d3e4f5a6b';

    protected function setUp(): void {
        parent::setUp();
        require_once dirname( __DIR__ ) . '/bootstrap.php';
        $GLOBALS['wp_options'] = array();
        $_COOKIE = array();
        $_GET    = array();
        $_SERVER['HTTP_REFERER']    = '';
        $_SERVER['HTTP_USER_AGENT'] = 'PHPUnit';
        $_SERVER['HTTP_HOST']       = 'example.com';
        $_SERVER['REQUEST_URI']     = '/shop?afclid=' . self::CLICK;
        require_once dirname( __DIR__, 2 ) . '/includes/tracking/class-affilync-tracking-cookie-handler.php';
    }

    private function capture( array $get ) {
        $_GET    = $get;
        $handler = new Affilync_Tracking_Cookie_Handler();
        $handler->capture_tracking_params();
        return $handler;
    }

    public function test_afclid_is_captured_as_the_click_id() {
        $handler = $this->capture(
            array( 'afclid' => self::CLICK, 'tag' => 'affcode1', 'link_id' => 'l1' )
        );
        $this->assertSame( self::CLICK, $handler->get_click_id() );
    }

    public function test_afclid_is_captured_with_a_saved_param_list_that_predates_it() {
        $GLOBALS['wp_options']['affilync_settings'] = array(
            'track_url_params' => array( 'ref', 'aff', 'campaign', 'click_id', 'link_id' ),
        );
        $handler = $this->capture( array( 'afclid' => self::CLICK ) );
        $this->assertSame( self::CLICK, $handler->get_click_id() );
    }

    public function test_an_explicit_click_id_still_wins_over_afclid() {
        $handler = $this->capture( array( 'click_id' => 'explicit-1', 'afclid' => self::CLICK ) );
        $this->assertSame( 'explicit-1', $handler->get_click_id() );
    }

    public function test_tracking_disabled_captures_nothing() {
        $GLOBALS['wp_options']['affilync_settings'] = array( 'tracking_enabled' => false );
        $handler = $this->capture( array( 'afclid' => self::CLICK ) );
        $this->assertNull( $handler->get_click_id() );
    }
}
