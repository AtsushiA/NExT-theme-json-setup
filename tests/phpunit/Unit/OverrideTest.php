<?php
/**
 * Unit tests for Next_Theme_Json_Override::get().
 *
 * @package NExT_Theme_Json_Setup
 */

namespace NextThemeJsonSetup\Tests\Unit;

use Brain\Monkey\Functions;
use Next_Theme_Json_Override;
use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * get() の JSON パース挙動と register() のフック登録を WordPress 非依存で検証する.
 */
class OverrideTest extends TestCase {

	/**
	 * register() は theme 階層のフィルターにだけ apply_overrides を登録する.
	 *
	 * @return void
	 */
	public function test_register(): void {
		$override = new Next_Theme_Json_Override();
		$override->register();

		$test_cases = array(
			array(
				'test_condition_name' => 'wp_theme_json_data_theme に apply_overrides を指定して確認 => 登録されている',
				'hook_name'           => 'wp_theme_json_data_theme',
				'callback'            => array( $override, 'apply_overrides' ),
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'wp_theme_json_data_theme にコールバック指定なしで確認 => 登録されている',
				'hook_name'           => 'wp_theme_json_data_theme',
				'callback'            => false,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'wp_theme_json_data_user（ブロックエディターに反映されない階層）=> 登録されていない',
				'hook_name'           => 'wp_theme_json_data_user',
				'callback'            => array( $override, 'apply_overrides' ),
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'wp_theme_json_data_default => 登録されていない',
				'hook_name'           => 'wp_theme_json_data_default',
				'callback'            => array( $override, 'apply_overrides' ),
				'expected'            => false,
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = false !== has_filter( $case['hook_name'], $case['callback'] );

			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * 有効な JSON は連想配列としてデコードされる.
	 *
	 * @return void
	 */
	public function test_get_returns_array_for_valid_json(): void {
		Functions\when( 'get_option' )->justReturn( '{"version":3,"settings":{"color":{"custom":true}}}' );

		$result = Next_Theme_Json_Override::get();

		$this->assertSame( 3, $result['version'] );
		$this->assertTrue( $result['settings']['color']['custom'] );
	}

	/**
	 * 空文字列のオプションは空配列を返す.
	 *
	 * @return void
	 */
	public function test_get_returns_empty_array_when_option_empty(): void {
		Functions\when( 'get_option' )->justReturn( '' );

		$this->assertSame( array(), Next_Theme_Json_Override::get() );
	}

	/**
	 * 不正な JSON は空配列を返す（例外を投げない）.
	 *
	 * @return void
	 */
	public function test_get_returns_empty_array_for_invalid_json(): void {
		Functions\when( 'get_option' )->justReturn( '{ not valid json' );

		$this->assertSame( array(), Next_Theme_Json_Override::get() );
	}

	/**
	 * find_unsafe_css_value() はカスタム CSS と CSS を差し込める値の位置を返す.
	 *
	 * @return void
	 */
	public function test_find_unsafe_css_value(): void {
		$test_cases = array(
			array(
				'test_condition_name' => 'トグル・色・サイズ・プリセット参照だけ => null',
				'data'                => array(
					'version'  => 3,
					'settings' => array(
						'appearanceTools' => true,
						'color'           => array( 'palette' => array( array( 'slug' => 'base', 'name' => 'Base', 'color' => '#ffffff' ) ) ),
						'typography'      => array( 'fontFamilies' => array( array( 'slug' => 'inter', 'name' => 'Inter', 'fontFamily' => '"Inter", sans-serif' ) ) ),
					),
					'styles'   => array(
						'spacing'    => array( 'blockGap' => 'var:preset|spacing|50' ),
						'typography' => array( 'fontSize' => 'clamp(1rem, 2vw, 3rem)' ),
					),
				),
				'expected'            => null,
			),
			array(
				'test_condition_name' => 'styles.css（カスタム CSS）=> styles.css',
				'data'                => array( 'styles' => array( 'css' => 'body{color:red}' ) ),
				'expected'            => 'styles.css',
			),
			array(
				'test_condition_name' => 'ブロック別のカスタム CSS => そのパス',
				'data'                => array( 'styles' => array( 'blocks' => array( 'core/paragraph' => array( 'css' => 'color:red' ) ) ) ),
				'expected'            => 'styles.blocks.core/paragraph.css',
			),
			array(
				'test_condition_name' => '宣言から抜け出す値 => そのパス',
				'data'                => array( 'styles' => array( 'color' => array( 'background' => 'red;}body{display:none' ) ) ),
				'expected'            => 'styles.color.background',
			),
			array(
				'test_condition_name' => 'style 要素を閉じる値 => そのパス',
				'data'                => array( 'styles' => array( 'color' => array( 'text' => '</style><script>alert(1)</script>' ) ) ),
				'expected'            => 'styles.color.text',
			),
			array(
				'test_condition_name' => 'プリセットの値 => 配列の添字を含むパス',
				'data'                => array( 'settings' => array( 'color' => array( 'palette' => array( array( 'slug' => 'x', 'name' => 'X', 'color' => 'red;}' ) ) ) ) ),
				'expected'            => 'settings.color.palette.0.color',
			),
			array(
				'test_condition_name' => 'settings.custom のキー（CSS 変数名になる）=> そのパス',
				'data'                => array( 'settings' => array( 'custom' => array( 'a;}body{x' => '1' ) ) ),
				'expected'            => 'settings.custom.a;}body{x',
			),
			array(
				'test_condition_name' => 'バックスラッシュ（CSS エスケープ）を含む値 => そのパス',
				'data'                => array( 'styles' => array( 'color' => array( 'text' => 'red\\3b' ) ) ),
				'expected'            => 'styles.color.text',
			),
		);

		foreach ( $test_cases as $case ) {
			$this->assertSame( $case['expected'], Next_Theme_Json_Override::find_unsafe_css_value( $case['data'] ), $case['test_condition_name'] );
		}
	}
}
