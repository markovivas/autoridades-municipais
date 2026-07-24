<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AM_Database {
	const OPTION_DB_VERSION = 'am_db_version';
	const DB_VERSION        = '1.1.0';

	public static function activate() {
		self::create_tables();
		self::seed_defaults();
		update_option( self::OPTION_DB_VERSION, self::DB_VERSION );
	}

	public static function maybe_upgrade() {
		$current_version = get_option( self::OPTION_DB_VERSION );

		if ( self::DB_VERSION === $current_version ) {
			return;
		}

		self::create_tables();
		update_option( self::OPTION_DB_VERSION, self::DB_VERSION );
	}

	public static function get_table( $name ) {
		global $wpdb;

		return $wpdb->prefix . 'am_' . $name;
	}

	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$categories      = self::get_table( 'categories' );
		$institutions    = self::get_table( 'institutions' );
		$positions       = self::get_table( 'positions' );
		$people          = self::get_table( 'people' );

		$sql = "
		CREATE TABLE {$categories} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL,
			slug VARCHAR(190) NOT NULL,
			sort_order INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug)
		) {$charset_collate};

		CREATE TABLE {$institutions} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			category_id BIGINT UNSIGNED NOT NULL,
			name VARCHAR(190) NOT NULL,
			slug VARCHAR(190) NOT NULL,
			sort_order INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY category_id (category_id),
			UNIQUE KEY slug (slug)
		) {$charset_collate};

		CREATE TABLE {$positions} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			institution_id BIGINT UNSIGNED NOT NULL,
			title VARCHAR(190) NOT NULL,
			sort_order INT NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY institution_id (institution_id)
		) {$charset_collate};

		CREATE TABLE {$people} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			position_id BIGINT UNSIGNED NOT NULL,
			name VARCHAR(190) NOT NULL,
			phone VARCHAR(60) NOT NULL DEFAULT '',
			email VARCHAR(190) NOT NULL DEFAULT '',
			term_start DATE NULL,
			term_end DATE NULL,
			photo_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			photo_focus_x SMALLINT UNSIGNED NOT NULL DEFAULT 50,
			photo_focus_y SMALLINT UNSIGNED NOT NULL DEFAULT 50,
			bio LONGTEXT NULL,
			sort_order INT NOT NULL DEFAULT 0,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY position_id (position_id),
			KEY is_active (is_active)
		) {$charset_collate};
		";

		dbDelta( $sql );
	}

	public static function seed_defaults() {
		$categories = self::default_structure();

		foreach ( $categories as $category_data ) {
			$category_id = self::find_or_create_category(
				array(
					'name'       => $category_data['name'],
					'slug'       => $category_data['slug'],
					'sort_order' => $category_data['sort_order'],
				)
			);

			foreach ( $category_data['institutions'] as $institution_index => $institution_data ) {
				$institution_id = self::find_or_create_institution(
					array(
						'category_id' => $category_id,
						'name'        => $institution_data['name'],
						'slug'        => $institution_data['slug'],
						'sort_order'  => isset( $institution_data['sort_order'] ) ? $institution_data['sort_order'] : $institution_index,
					)
				);

				foreach ( $institution_data['positions'] as $position_index => $position_title ) {
					self::find_or_create_position(
						array(
							'institution_id' => $institution_id,
							'title'          => $position_title,
							'sort_order'     => $position_index,
						)
					);
				}
			}
		}
	}

	public static function default_structure() {
		return array(
			array(
				'name'       => 'Poder Executivo',
				'slug'       => 'poder-executivo',
				'sort_order' => 10,
				'institutions' => array(
					array(
						'name'      => 'Prefeitura Municipal',
						'slug'      => 'prefeitura-municipal',
						'positions' => array(
							'Prefeito',
						),
					),
				),
			),
			array(
				'name'       => 'Poder Legislativo',
				'slug'       => 'poder-legislativo',
				'sort_order' => 20,
				'institutions' => array(
					array(
						'name'      => 'Camara Municipal',
						'slug'      => 'camara-municipal',
						'positions' => array(
							'Vereador',
						),
					),
				),
			),
			array(
				'name'       => 'Poder Judiciario',
				'slug'       => 'poder-judiciario',
				'sort_order' => 30,
				'institutions' => array(
					array(
						'name'      => 'Forum',
						'slug'      => 'forum',
						'positions' => array(
							'Juiz de Direito',
						),
					),
				),
			),
		);
	}

	public static function get_categories() {
		global $wpdb;

		$table = self::get_table( 'categories' );

		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC, name ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_institutions( $category_id = 0 ) {
		global $wpdb;

		$table = self::get_table( 'institutions' );

		if ( $category_id > 0 ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE category_id = %d ORDER BY sort_order ASC, name ASC",
					$category_id
				)
			);
		}

		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC, name ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_positions( $institution_id = 0 ) {
		global $wpdb;

		$table = self::get_table( 'positions' );

		if ( $institution_id > 0 ) {
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE institution_id = %d ORDER BY sort_order ASC, title ASC",
					$institution_id
				)
			);
		}

		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY sort_order ASC, title ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_people() {
		global $wpdb;

		$people_table       = self::get_table( 'people' );
		$positions_table    = self::get_table( 'positions' );
		$institutions_table = self::get_table( 'institutions' );
		$categories_table   = self::get_table( 'categories' );

		$sql = "
			SELECT p.*, pos.title AS position_title, i.name AS institution_name, c.name AS category_name
			FROM {$people_table} p
			INNER JOIN {$positions_table} pos ON pos.id = p.position_id
			INNER JOIN {$institutions_table} i ON i.id = pos.institution_id
			INNER JOIN {$categories_table} c ON c.id = i.category_id
			ORDER BY c.sort_order ASC, i.sort_order ASC, pos.sort_order ASC, p.sort_order ASC, p.name ASC
		";

		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_category( $id ) {
		return self::get_row_by_id( 'categories', $id );
	}

	public static function get_institution( $id ) {
		return self::get_row_by_id( 'institutions', $id );
	}

	public static function get_position( $id ) {
		return self::get_row_by_id( 'positions', $id );
	}

	public static function get_person( $id ) {
		return self::get_row_by_id( 'people', $id );
	}

	public static function ensure_category( $name, $slug = '', $sort_order = 0 ) {
		global $wpdb;

		$name = sanitize_text_field( $name );
		$slug = sanitize_title( $slug ? $slug : $name );
		$table = self::get_table( 'categories' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE slug = %s OR name = %s LIMIT 1",
				$slug,
				$name
			)
		);

		if ( $row ) {
			return (int) $row->id;
		}

		return self::find_or_create_category(
			array(
				'name'       => $name,
				'slug'       => $slug,
				'sort_order' => absint( $sort_order ),
			)
		);
	}

	public static function ensure_institution( $category_id, $name, $slug = '', $sort_order = 0 ) {
		global $wpdb;

		$name  = sanitize_text_field( $name );
		$slug  = sanitize_title( $slug ? $slug : $name );
		$table = self::get_table( 'institutions' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE category_id = %d AND (slug = %s OR name = %s) LIMIT 1",
				absint( $category_id ),
				$slug,
				$name
			)
		);

		if ( $row ) {
			return (int) $row->id;
		}

		return self::find_or_create_institution(
			array(
				'category_id' => absint( $category_id ),
				'name'        => $name,
				'slug'        => $slug,
				'sort_order'  => absint( $sort_order ),
			)
		);
	}

	public static function ensure_position( $institution_id, $title, $sort_order = 0 ) {
		return self::find_or_create_position(
			array(
				'institution_id' => absint( $institution_id ),
				'title'          => sanitize_text_field( $title ),
				'sort_order'     => absint( $sort_order ),
			)
		);
	}

	public static function person_exists_for_position( $position_id, $name ) {
		global $wpdb;

		$table = self::get_table( 'people' );

		$row = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE position_id = %d AND name = %s LIMIT 1",
				absint( $position_id ),
				sanitize_text_field( $name )
			)
		);

		return ! empty( $row );
	}

	public static function upsert_category( $data ) {
		global $wpdb;

		$table   = self::get_table( 'categories' );
		$payload = array(
			'name'       => sanitize_text_field( $data['name'] ),
			'slug'       => sanitize_title( $data['slug'] ? $data['slug'] : $data['name'] ),
			'sort_order' => isset( $data['sort_order'] ) ? absint( $data['sort_order'] ) : 0,
			'updated_at' => current_time( 'mysql' ),
		);

		if ( ! empty( $data['id'] ) ) {
			return $wpdb->update( $table, $payload, array( 'id' => absint( $data['id'] ) ) );
		}

		$payload['created_at'] = current_time( 'mysql' );

		return $wpdb->insert( $table, $payload );
	}

	public static function upsert_institution( $data ) {
		global $wpdb;

		$table   = self::get_table( 'institutions' );
		$payload = array(
			'category_id' => absint( $data['category_id'] ),
			'name'        => sanitize_text_field( $data['name'] ),
			'slug'        => sanitize_title( $data['slug'] ? $data['slug'] : $data['name'] ),
			'sort_order'  => isset( $data['sort_order'] ) ? absint( $data['sort_order'] ) : 0,
			'updated_at'  => current_time( 'mysql' ),
		);

		if ( ! empty( $data['id'] ) ) {
			return $wpdb->update( $table, $payload, array( 'id' => absint( $data['id'] ) ) );
		}

		$payload['created_at'] = current_time( 'mysql' );

		return $wpdb->insert( $table, $payload );
	}

	public static function upsert_position( $data ) {
		global $wpdb;

		$table   = self::get_table( 'positions' );
		$payload = array(
			'institution_id' => absint( $data['institution_id'] ),
			'title'          => sanitize_text_field( $data['title'] ),
			'sort_order'     => isset( $data['sort_order'] ) ? absint( $data['sort_order'] ) : 0,
			'updated_at'     => current_time( 'mysql' ),
		);

		if ( ! empty( $data['id'] ) ) {
			return $wpdb->update( $table, $payload, array( 'id' => absint( $data['id'] ) ) );
		}

		$payload['created_at'] = current_time( 'mysql' );

		return $wpdb->insert( $table, $payload );
	}

	public static function upsert_person( $data ) {
		global $wpdb;

		$table   = self::get_table( 'people' );
		$payload = array(
			'position_id' => absint( $data['position_id'] ),
			'name'        => sanitize_text_field( $data['name'] ),
			'phone'       => sanitize_text_field( $data['phone'] ),
			'email'       => sanitize_email( $data['email'] ),
			'term_start'  => self::normalize_date( $data['term_start'] ),
			'term_end'    => self::normalize_date( $data['term_end'] ),
			'photo_id'    => isset( $data['photo_id'] ) ? absint( $data['photo_id'] ) : 0,
			'photo_focus_x' => isset( $data['photo_focus_x'] ) ? min( 100, max( 0, absint( $data['photo_focus_x'] ) ) ) : 50,
			'photo_focus_y' => isset( $data['photo_focus_y'] ) ? min( 100, max( 0, absint( $data['photo_focus_y'] ) ) ) : 50,
			'bio'         => isset( $data['bio'] ) ? wp_kses_post( $data['bio'] ) : '',
			'sort_order'  => isset( $data['sort_order'] ) ? absint( $data['sort_order'] ) : 0,
			'is_active'   => empty( $data['is_active'] ) ? 0 : 1,
			'updated_at'  => current_time( 'mysql' ),
		);

		if ( ! empty( $data['id'] ) ) {
			return $wpdb->update( $table, $payload, array( 'id' => absint( $data['id'] ) ) );
		}

		$payload['created_at'] = current_time( 'mysql' );

		return $wpdb->insert( $table, $payload );
	}

	public static function delete_category( $id ) {
		global $wpdb;

		$id                = absint( $id );
		$institutions      = self::get_institutions( $id );
		$institutions_table = self::get_table( 'institutions' );
		$categories_table   = self::get_table( 'categories' );

		foreach ( $institutions as $institution ) {
			self::delete_institution( $institution->id );
		}

		return $wpdb->delete( $categories_table, array( 'id' => $id ) );
	}

	public static function delete_institution( $id ) {
		global $wpdb;

		$id              = absint( $id );
		$positions       = self::get_positions( $id );
		$institutions_table = self::get_table( 'institutions' );

		foreach ( $positions as $position ) {
			self::delete_position( $position->id );
		}

		return $wpdb->delete( $institutions_table, array( 'id' => $id ) );
	}

	public static function delete_position( $id ) {
		global $wpdb;

		$id           = absint( $id );
		$people_table = self::get_table( 'people' );

		$wpdb->delete( $people_table, array( 'position_id' => $id ) );

		return $wpdb->delete( self::get_table( 'positions' ), array( 'id' => $id ) );
	}

	public static function delete_person( $id ) {
		global $wpdb;

		return $wpdb->delete( self::get_table( 'people' ), array( 'id' => absint( $id ) ) );
	}

	public static function get_frontend_listing( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'category_id'  => 0,
			'search'       => '',
			'active_only'  => true,
		);
		$args     = wp_parse_args( $args, $defaults );

		$people_table       = self::get_table( 'people' );
		$positions_table    = self::get_table( 'positions' );
		$institutions_table = self::get_table( 'institutions' );
		$categories_table   = self::get_table( 'categories' );

		$where   = array( '1 = 1' );
		$params  = array();

		if ( ! empty( $args['active_only'] ) ) {
			$where[] = '(p.id IS NULL OR p.is_active = 1)';
		}

		if ( ! empty( $args['category_id'] ) ) {
			$where[] = 'c.id = %d';
			$params[] = absint( $args['category_id'] );
		}

		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(p.name LIKE %s OR pos.title LIKE %s OR i.name LIKE %s OR c.name LIKE %s)';
			$params  = array_merge( $params, array( $like, $like, $like, $like ) );
		}

		$sql = "
			SELECT
				c.id AS category_id,
				c.name AS category_name,
				c.sort_order AS category_order,
				i.id AS institution_id,
				i.name AS institution_name,
				i.sort_order AS institution_order,
				pos.id AS position_id,
				pos.title AS position_title,
				pos.sort_order AS position_order,
				p.id AS person_id,
				p.name AS person_name,
				p.phone,
				p.email,
				p.term_start,
				p.term_end,
				p.photo_id,
				p.is_active,
				p.bio,
				p.sort_order AS person_order
			FROM {$categories_table} c
			INNER JOIN {$institutions_table} i ON i.category_id = c.id
			INNER JOIN {$positions_table} pos ON pos.institution_id = i.id
			LEFT JOIN {$people_table} p ON p.position_id = pos.id
			WHERE " . implode( ' AND ', $where ) . '
			ORDER BY c.sort_order ASC, i.sort_order ASC, pos.sort_order ASC, p.sort_order ASC, p.name ASC
		';

		if ( ! empty( $params ) ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		return $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	private static function get_row_by_id( $table_name, $id ) {
		global $wpdb;

		$table = self::get_table( $table_name );

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d",
				absint( $id )
			)
		);
	}

	private static function normalize_date( $value ) {
		$value = sanitize_text_field( $value );

		if ( empty( $value ) ) {
			return null;
		}

		$timestamp = strtotime( $value );

		if ( false === $timestamp ) {
			return null;
		}

		return gmdate( 'Y-m-d', $timestamp );
	}

	private static function find_or_create_category( $data ) {
		global $wpdb;

		$table = self::get_table( 'categories' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE slug = %s",
				$data['slug']
			)
		);

		if ( $row ) {
			return (int) $row->id;
		}

		$wpdb->insert(
			$table,
			array(
				'name'       => $data['name'],
				'slug'       => $data['slug'],
				'sort_order' => $data['sort_order'],
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			)
		);

		return (int) $wpdb->insert_id;
	}

	private static function find_or_create_institution( $data ) {
		global $wpdb;

		$table = self::get_table( 'institutions' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE slug = %s",
				$data['slug']
			)
		);

		if ( $row ) {
			return (int) $row->id;
		}

		$wpdb->insert(
			$table,
			array(
				'category_id' => $data['category_id'],
				'name'        => $data['name'],
				'slug'        => $data['slug'],
				'sort_order'  => $data['sort_order'],
				'created_at'  => current_time( 'mysql' ),
				'updated_at'  => current_time( 'mysql' ),
			)
		);

		return (int) $wpdb->insert_id;
	}

	private static function find_or_create_position( $data ) {
		global $wpdb;

		$table = self::get_table( 'positions' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE institution_id = %d AND title = %s",
				$data['institution_id'],
				$data['title']
			)
		);

		if ( $row ) {
			return (int) $row->id;
		}

		$wpdb->insert(
			$table,
			array(
				'institution_id' => $data['institution_id'],
				'title'          => $data['title'],
				'sort_order'     => $data['sort_order'],
				'created_at'     => current_time( 'mysql' ),
				'updated_at'     => current_time( 'mysql' ),
			)
		);

		return (int) $wpdb->insert_id;
	}
}
