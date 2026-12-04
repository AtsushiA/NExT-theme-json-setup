<?php
/**
 * Integration tests for the main plugin file.
 *
 * @package NExT_Theme_Json_Setup
 */

namespace NextThemeJsonSetup\Tests\Integration;

use Next_Theme_Json_Override;
use WP_REST_Request;
use WP_Theme_JSON_Resolver;
use WP_UnitTestCase;

/**
 * プラグイン読み込み時に登録した処理が、ブロックエディターに届くことを検証する.
 */
class PluginTest extends WP_UnitTestCase {

	/**
	 * 各テスト後にオプションと theme.json のキャッシュを掃除する.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		Next_Theme_Json_Override::clear();
		wp_clean_theme_json_cache();
		parent::tear_down();
	}

	/**
	 * 読み込み時に登録したオーバーライドが、ブロックエディターが読む REST API のテーマ階層に反映される.
	 *
	 * ブロックエディターは /wp/v2/global-styles/themes/{stylesheet}（テーマ階層まで）と
	 * /wp/v2/global-styles/{id}（DB に保存されたユーザー設定）から設定を組み立て直すため、
	 * 前者に反映されていないとエディターで設定が使えない.
	 *
	 * @return void
	 */
	public function test_next_theme_json_setup_register_override(): void {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$test_cases = array(
			array(
				'test_condition_name' => 'typography.writingMode を true で保存した場合 => REST のテーマ階層でも true',
				'option_value'        => '{"version":3,"settings":{"typography":{"writingMode":true}}}',
				'setting_path'        => array( 'typography', 'writingMode' ),
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'settings.custom に値を保存した場合 => REST のテーマ階層に同じ値が入る',
				'option_value'        => '{"version":3,"settings":{"custom":{"nextThemeJsonSetupTest":"applied"}}}',
				'setting_path'        => array( 'custom', 'nextThemeJsonSetupTest' ),
				'expected'            => 'applied',
			),
			array(
				'test_condition_name' => 'オーバーライドが未保存の場合 => REST のテーマ階層に値は入らない',
				'option_value'        => '',
				'setting_path'        => array( 'custom', 'nextThemeJsonSetupTest' ),
				'expected'            => null,
			),
			array(
				'test_condition_name' => '不正な JSON が保存されている場合 => REST のテーマ階層に値は入らない',
				'option_value'        => '{ not valid json',
				'setting_path'        => array( 'custom', 'nextThemeJsonSetupTest' ),
				'expected'            => null,
			),
		);

		foreach ( $test_cases as $case ) {
			// オーバーライドを保存し、計算済みの theme.json を破棄する.
			update_option( Next_Theme_Json_Override::OPTION_KEY, $case['option_value'], false );
			wp_clean_theme_json_cache();
			WP_Theme_JSON_Resolver::clean_cached_data();

			// ブロックエディターと同じ REST API からテーマ階層の設定を取得する.
			$request  = new WP_REST_Request( 'GET', '/wp/v2/global-styles/themes/' . get_stylesheet() );
			$response = rest_do_request( $request );
			$settings = $response->get_data()['settings'] ?? array();

			$actual = _wp_array_get( $settings, $case['setting_path'], null );

			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}
}
