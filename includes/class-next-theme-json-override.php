<?php
/**
 * theme.json オーバーライド
 *
 * wp_theme_json_data_theme フィルターを使って、プラグインが保存した設定を
 * テーマの theme.json の上に重ねて注入する。
 *
 * WordPress theme.json カスケード（低 → 高）:
 *   default < blocks < theme（テーマ < プラグイン ← ここに注入） < user
 *
 * theme レベルに注入するのは、ブロックエディターが REST API
 * （/wp/v2/global-styles/themes/{stylesheet}）から取得する設定にも反映させるため。
 * このエンドポイントは theme レベルまでをマージして返し、user レベルのフィルターは通らない。
 * サイトエディターでユーザーが保存したグローバルスタイル（user レベル）はプラグインの設定より優先される。
 *
 * @package NExT_Theme_Json_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * theme.json オーバーライドを管理するクラス。
 */
class Next_Theme_Json_Override {

	/**
	 * wp_options に保存するオプションキー。
	 *
	 * @var string
	 */
	const OPTION_KEY = 'next_theme_json_setup_overrides';

	/**
	 * フックを登録する。
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'wp_theme_json_data_theme', array( $this, 'apply_overrides' ) );
	}

	/**
	 * プラグインの設定を theme レベルの theme.json に重ねて注入する。
	 *
	 * @param WP_Theme_JSON_Data $theme_json theme.json データオブジェクト。
	 * @return WP_Theme_JSON_Data
	 */
	public function apply_overrides( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
		$json = get_option( self::OPTION_KEY, '' );

		if ( empty( $json ) ) {
			return $theme_json;
		}

		$data = json_decode( $json, true );

		if ( json_last_error() !== JSON_ERROR_NONE || empty( $data ) ) {
			return $theme_json;
		}

		// version が無ければ付与する。
		if ( empty( $data['version'] ) ) {
			$data['version'] = 3;
		}

		$theme_json->update_with( $data );

		return $theme_json;
	}

	/**
	 * 保存済みオーバーライドを取得（連想配列）。
	 *
	 * @return array
	 */
	public static function get(): array {
		$json = get_option( self::OPTION_KEY, '' );

		if ( empty( $json ) ) {
			return array();
		}

		$data = json_decode( $json, true );
		return ( json_last_error() === JSON_ERROR_NONE && is_array( $data ) ) ? $data : array();
	}

	/**
	 * オーバーライドを保存する。
	 *
	 * @param array $data 保存するデータ。
	 * @return void
	 */
	public static function save( array $data ): void {
		$json = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		update_option( self::OPTION_KEY, $json, false );
	}

	/**
	 * 任意の CSS を差し込める値を探し、見つかった位置（ドット区切りのパス）を返す。
	 *
	 * プラグインの設定は theme レベル（テーマファイルと同じく信頼されるデータ）として注入されるため、
	 * コアがサイトエディターのグローバルスタイルに行う edit_css / unfiltered_html の権限チェックを通らない。
	 * unfiltered_html を持たないユーザー（マルチサイトのサイト管理者など）の保存では、
	 * 次のものを含むデータを拒否するためにこのメソッドを使う。
	 *
	 * - `css` キー（カスタム CSS。コアでは edit_css 権限が必要）。
	 * - CSS の宣言・ルール・style 要素から抜け出せる文字（`{` `}` `;` `<` `>` `\`）を含むキーまたは文字列値。
	 *
	 * @param array  $data   調べるデータ。
	 * @param string $prefix 再帰呼び出し用のパスの接頭辞。
	 * @return string|null 見つかった位置のパス。安全な場合は null。
	 */
	public static function find_unsafe_css_value( array $data, string $prefix = '' ): ?string {
		foreach ( $data as $key => $value ) {
			$path = '' === $prefix ? (string) $key : $prefix . '.' . $key;

			if ( is_string( $key ) && ( 'css' === $key || self::contains_unsafe_css_chars( $key ) ) ) {
				return $path;
			}

			if ( is_string( $value ) && self::contains_unsafe_css_chars( $value ) ) {
				return $path;
			}

			if ( is_array( $value ) ) {
				$found = self::find_unsafe_css_value( $value, $path );
				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * CSS の宣言・ルール・style 要素から抜け出せる文字を含むかどうか。
	 *
	 * @param string $value 調べる文字列。
	 * @return bool
	 */
	private static function contains_unsafe_css_chars( string $value ): bool {
		return 1 === preg_match( '/[{}<>;\\\\]/', $value );
	}

	/**
	 * オーバーライドを削除する（リセット）。
	 *
	 * @return void
	 */
	public static function clear(): void {
		delete_option( self::OPTION_KEY );
	}
}
