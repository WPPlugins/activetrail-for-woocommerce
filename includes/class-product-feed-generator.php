<?php
// phpcs:disable WordPress.WP.I18n.TextDomainMismatch
// Text domain 'activetrail-for-woocommerce' is correct per WordPress review requirements.
/**
 * ActiveTrail Product Feed Generator
 *
 * @package ActiveTrail_WooCommerce
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ActiveTrail Product Feed Generator Class
 */
class ActiveTrail_Product_Feed_Generator {

	/**
	 * Generate Google XML feed
	 *
	 * @return string
	 */
	public function generate_google_xml() {
		$this->log( '🚀 Starting Google XML feed generation', 'info' );

		$start_time = microtime( true );
		$feed_data  = $this->get_feed_data();
		$data_time  = microtime( true );

		$this->log(
			'📊 Feed data retrieved',
			'debug',
			array(
				'products_count'          => count( $feed_data['products'] ),
				'data_generation_time_ms' => round( ( $data_time - $start_time ) * 1000, 2 ),
				'feed_title'              => $feed_data['title'],
			)
		);

		if ( empty( $feed_data['products'] ) ) {
			$this->log( '⚠️ No products found for Google XML feed', 'warning' );
			$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
			$xml .= '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n";
			$xml .= '<channel>' . "\n";
			$xml .= '<title><![CDATA[No Products Available]]></title>' . "\n";
			$xml .= '<description><![CDATA[No products are currently available in the feed]]></description>' . "\n";
			$xml .= '<link>' . esc_url( get_site_url() ) . '</link>' . "\n";
			$xml .= '<lastBuildDate>' . gmdate( 'D, d M Y H:i:s T' ) . '</lastBuildDate>' . "\n";
			$xml .= '</channel>' . "\n";
			$xml .= '</rss>';
			return $xml;
		}

		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n";
		$xml .= '<channel>' . "\n";

		// Channel info.
		$xml .= '<title><![CDATA[' . esc_html( $feed_data['title'] ) . ']]></title>' . "\n";
		$xml .= '<description><![CDATA[' . esc_html( $feed_data['description'] ) . ']]></description>' . "\n";
		$xml .= '<link>' . esc_url( $feed_data['link'] ) . '</link>' . "\n";
		$xml .= '<lastBuildDate>' . $feed_data['lastBuildDate'] . '</lastBuildDate>' . "\n";

		$this->log( '📝 XML header and channel info added', 'debug' );

		// Products.
		$products_added   = 0;
		$products_skipped = 0;

		foreach ( $feed_data['products'] as $index => $product ) {
			try {
				$xml .= '<item>' . "\n";
				$xml .= '<g:id>' . esc_html( $product['id'] ) . '</g:id>' . "\n";
				$xml .= '<title><![CDATA[' . esc_html( $product['title'] ) . ']]></title>' . "\n";
				$xml .= '<description><![CDATA[' . esc_html( $product['description'] ) . ']]></description>' . "\n";
				$xml .= '<link>' . esc_url( $product['link'] ) . '</link>' . "\n";
				$xml .= '<g:image_link>' . esc_url( $product['image_link'] ) . '</g:image_link>' . "\n";
				$xml .= '<g:availability>' . esc_html( $product['availability'] ) . '</g:availability>' . "\n";
				$xml .= '<g:price>' . esc_html( $product['price'] ) . '</g:price>' . "\n";
				$xml .= '<g:brand><![CDATA[' . esc_html( $product['brand'] ) . ']]></g:brand>' . "\n";
				$xml .= '<g:condition>' . esc_html( $product['condition'] ) . '</g:condition>' . "\n";

				if ( ! empty( $product['mpn'] ) ) {
					$xml .= '<g:mpn>' . esc_html( $product['mpn'] ) . '</g:mpn>' . "\n";
				}

				if ( ! empty( $product['gtin'] ) ) {
					$xml .= '<g:gtin>' . esc_html( $product['gtin'] ) . '</g:gtin>' . "\n";
				}

				if ( ! empty( $product['google_product_category'] ) ) {
					$xml .= '<g:google_product_category><![CDATA[' . esc_html( $product['google_product_category'] ) . ']]></g:google_product_category>' . "\n";
				}

				if ( ! empty( $product['product_type'] ) ) {
					$xml .= '<g:product_type><![CDATA[' . esc_html( $product['product_type'] ) . ']]></g:product_type>' . "\n";
				}

				if ( ! empty( $product['sale_price'] ) ) {
					$xml .= '<g:sale_price>' . esc_html( $product['sale_price'] ) . '</g:sale_price>' . "\n";
				}

				// Add item_group_id for variations.
				if ( ! empty( $product['item_group_id'] ) ) {
					$xml .= '<g:item_group_id>' . esc_html( $product['item_group_id'] ) . '</g:item_group_id>' . "\n";
				}

				// Add identifier_exists.
				$xml .= '<g:identifier_exists>' . esc_html( $product['identifier_exists'] ) . '</g:identifier_exists>' . "\n";

				// Add additional image links.
				if ( ! empty( $product['additional_image_links'] ) && is_array( $product['additional_image_links'] ) ) {
					foreach ( $product['additional_image_links'] as $additional_image ) {
						$xml .= '<g:additional_image_link>' . esc_url( $additional_image ) . '</g:additional_image_link>' . "\n";
					}
				}

				$xml .= '</item>' . "\n";
				++$products_added;

				// Log progress every 100 products.
				if ( ( $index + 1 ) % 100 === 0 ) {
					$this->log( '📈 XML generation progress: ' . ( $index + 1 ) . ' products processed', 'debug' );
				}
			} catch ( Exception $e ) {
				$this->log(
					'❌ Error processing product for XML: ' . $product['title'],
					'error',
					array(
						'product_id' => $product['id'],
						'error'      => $e->getMessage(),
					)
				);
				++$products_skipped;
			}
		}

		$xml .= '</channel>' . "\n";
		$xml .= '</rss>';

		$end_time            = microtime( true );
		$total_time          = round( ( $end_time - $start_time ) * 1000, 2 );
		$xml_generation_time = round( ( $end_time - $data_time ) * 1000, 2 );

		$this->log(
			'✅ Google XML feed generation completed',
			'info',
			array(
				'products_added'         => $products_added,
				'products_skipped'       => $products_skipped,
				'xml_size_bytes'         => strlen( $xml ),
				'xml_size_kb'            => round( strlen( $xml ) / 1024, 2 ),
				'total_time_ms'          => $total_time,
				'xml_generation_time_ms' => $xml_generation_time,
			)
		);

		return $xml;
	}

	/**
	 * Generate Facebook XML feed (Google Shopping format - Facebook accepts the same format)
	 *
	 * @return string
	 */
	public function generate_facebook_xml() {
		$this->log( '🚀 Starting Facebook XML feed generation', 'info' );

		// Facebook Catalog uses the same Google Shopping XML format.
		// So we can reuse the Google XML generator.
		return $this->generate_google_xml();
	}

	/**
	 * Generate Facebook JSON feed (Custom format)
	 *
	 * @return string
	 */
	public function generate_facebook_json() {
		$this->log( '🚀 Starting Facebook JSON feed generation', 'info' );

		$start_time = microtime( true );
		$feed_data  = $this->get_feed_data();
		$data_time  = microtime( true );

		$this->log(
			'📊 Feed data retrieved for JSON',
			'debug',
			array(
				'products_count'          => count( $feed_data['products'] ),
				'data_generation_time_ms' => round( ( $data_time - $start_time ) * 1000, 2 ),
			)
		);

		if ( empty( $feed_data['products'] ) ) {
			$this->log( '⚠️ No products found for Facebook JSON feed', 'warning' );
			$empty_feed = array(
				'data' => array(),
			);
			return wp_json_encode( $empty_feed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		}

		// Transform products for custom format.
		$products_data      = array();
		$products_processed = 0;
		$products_failed    = 0;

		foreach ( $feed_data['products'] as $index => $product ) {
			try {
				$transformed_product = $this->transform_product_for_custom_format( $product );
				$products_data[]     = $transformed_product; // Add to array instead of using product ID as key
				++$products_processed;

				// Log progress every 100 products.
				if ( ( $index + 1 ) % 100 === 0 ) {
					$this->log( '📈 JSON transformation progress: ' . ( $index + 1 ) . ' products processed', 'debug' );
				}
			} catch ( Exception $e ) {
				$this->log(
					'❌ Error transforming product for JSON: ' . $product['title'],
					'error',
					array(
						'product_id' => $product['id'],
						'error'      => $e->getMessage(),
					)
				);
				++$products_failed;
			}
		}

		// New structure without pagination, just data array.
		$custom_feed = array(
			'data' => $products_data,
		);

		$json_start  = microtime( true );
		$json_string = wp_json_encode( $custom_feed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		$json_end    = microtime( true );

		$end_time            = microtime( true );
		$total_time          = round( ( $end_time - $start_time ) * 1000, 2 );
		$transformation_time = round( ( $json_start - $data_time ) * 1000, 2 );
		$json_encoding_time  = round( ( $json_end - $json_start ) * 1000, 2 );

		$this->log(
			'✅ Facebook JSON feed generation completed',
			'info',
			array(
				'products_processed'     => $products_processed,
				'products_failed'        => $products_failed,
				'json_size_bytes'        => strlen( $json_string ),
				'json_size_kb'           => round( strlen( $json_string ) / 1024, 2 ),
				'total_time_ms'          => $total_time,
				'transformation_time_ms' => $transformation_time,
				'json_encoding_time_ms'  => $json_encoding_time,
			)
		);

		return $json_string;
	}

	/**
	 * Transform product for custom format (like the example you showed)
	 *
	 * @param array $product Product data
	 * @return array
	 */
	private function transform_product_for_custom_format( $product ) {
		// Get product object to access additional data.
		$wc_product = wc_get_product( $product['id'] );

		// Get the original prices from WooCommerce product.
		$original_regular_price = $wc_product ? $wc_product->get_regular_price() : '';
		$original_sale_price    = $wc_product ? $wc_product->get_sale_price() : '';

		// Use original prices if available, otherwise extract from formatted string.
		$price      = ! empty( $original_regular_price ) ? $original_regular_price : preg_replace( '/[^0-9.]/', '', $product['price'] );
		$sale_price = ! empty( $original_sale_price ) ? $original_sale_price : ( ! empty( $product['sale_price'] ) ? preg_replace( '/[^0-9.]/', '', $product['sale_price'] ) : '' );

		// Get current timestamp for created_at and updated_at.
		$timestamp = time();

		$custom_product = array(
			'id'           => (int) $product['id'],
			'title'        => $product['title'],
			'link'         => $product['link'],
			'image_link'   => ! empty( $product['image_link'] ) && $product['image_link'] !== wc_placeholder_img_src( 'large' ) ? $product['image_link'] : '',
			'availability' => $product['availability'],
			'description'  => $product['description'],
			'price'        => $price,
			'sale_price'   => $sale_price,
			'condition'    => 'New',
			'product_type' => 'כללי', // Fixed value as per request
			'quantity'     => 500, // Fixed value as per request
			'variant'      => 0, // 0 for simple products
			'parent_id'    => 0, // 0 for simple products
			'tags'         => array(), // Empty array as per request
			'sku'          => $product['mpn'] ?: '',
			'created_at'   => $timestamp,
			'updated_at'   => $timestamp,
		);

		return $custom_product;
	}

	/**
	 * Transform product for Facebook format (original)
	 *
	 * @param array $product Product data
	 * @return array
	 */
	private function transform_product_for_facebook( $product ) {
		// Extract price from formatted string (e.g., "29.99 USD" -> "29.99 USD").
		$price      = $product['price'];
		$sale_price = ! empty( $product['sale_price'] ) ? $product['sale_price'] : null;

		$facebook_product = array(
			'id'           => (string) $product['id'],
			'title'        => $product['title'],
			'description'  => $product['description'],
			'availability' => $this->map_availability_for_facebook( $product['availability'] ),
			'condition'    => $product['condition'],
			'price'        => $price,
			'link'         => $product['link'],
			'image_link'   => $product['image_link'],
			'brand'        => $product['brand'],
		);

		// Add sale price if available.
		if ( $sale_price ) {
			$facebook_product['sale_price'] = $sale_price;
		}

		// Add MPN if available.
		if ( ! empty( $product['mpn'] ) ) {
			$facebook_product['mpn'] = $product['mpn'];
		}

		// Add GTIN if available.
		if ( ! empty( $product['gtin'] ) ) {
			$facebook_product['gtin'] = $product['gtin'];
		}

		// Add product type.
		if ( ! empty( $product['product_type'] ) ) {
			$facebook_product['product_type'] = $product['product_type'];
		}

		// Add additional images.
		if ( ! empty( $product['additional_image_links'] ) && is_array( $product['additional_image_links'] ) ) {
			$facebook_product['additional_image_links'] = $product['additional_image_links'];
		}

		// Add item group ID for variations.
		if ( ! empty( $product['item_group_id'] ) ) {
			$facebook_product['item_group_id'] = (string) $product['item_group_id'];
		}

		return $facebook_product;
	}

	/**
	 * Map availability for Facebook
	 *
	 * @param string $wc_availability WooCommerce availability
	 * @return string
	 */
	private function map_availability_for_facebook( $wc_availability ) {
		$mapping = array(
			'in stock'     => 'in stock',
			'out of stock' => 'out of stock',
			'preorder'     => 'preorder',
		);

		return isset( $mapping[ $wc_availability ] ) ? $mapping[ $wc_availability ] : 'out of stock';
	}

	/**
	 * Get feed data
	 *
	 * @return array
	 */
	private function get_feed_data() {
		$this->log( '🏗️ Starting feed data generation', 'info' );

		// Check if ActiveTrail_Settings class exists.
		if ( class_exists( 'ActiveTrail_Settings' ) ) {
			$settings = ActiveTrail_Settings::get_all();
			$this->log(
				'✅ Using ActiveTrail_Settings class for configuration',
				'debug',
				array(
					'settings_keys' => array_keys( $settings ),
				)
			);
		} else {
			// Fallback to direct option access.
			$settings = array(
				'feed_title'       => get_option( 'activetrail_feed_title', '' ),
				'feed_description' => get_option( 'activetrail_feed_description', '' ),
			);
			$this->log(
				'⚠️ ActiveTrail_Settings class not found, using fallback options',
				'warning',
				array(
					'fallback_settings' => $settings,
				)
			);
		}

		$title         = $settings['feed_title'] ?: ( get_bloginfo( 'name' ) . ' - ' . esc_html__( 'Product Catalog', 'activetrail-for-woocommerce' ) );
		$description   = $settings['feed_description'] ?: get_bloginfo( 'description' );
		$link          = get_site_url();
		$lastBuildDate = gmdate( 'D, d M Y H:i:s T' );

		$this->log(
			'📋 Feed metadata prepared',
			'debug',
			array(
				'title'         => $title,
				'description'   => $description,
				'link'          => $link,
				'lastBuildDate' => $lastBuildDate,
			)
		);

		$this->log( '🔄 Starting products data generation', 'info' );
		$products = $this->get_products_data();
		$this->log(
			'✅ Products data generation completed',
			'info',
			array(
				'products_count' => count( $products ),
			)
		);

		$feed_data = array(
			'title'         => $title,
			'description'   => $description,
			'link'          => $link,
			'lastBuildDate' => $lastBuildDate,
			'products'      => $products,
		);

		$this->log(
			'🎯 Feed data generation completed',
			'info',
			array(
				'total_products' => count( $products ),
				'feed_title'     => $title,
			)
		);

		return apply_filters( 'activetrail_feed_data', $feed_data );
	}

	/**
	 * Get products data
	 *
	 * @return array
	 */
	private function get_products_data() {
		$products_data = array();
		$stats         = array(
			'total_found'          => 0,
			'could_not_load'       => 0,
			'hidden_products'      => 0,
			'variable_products'    => 0,
			'variations_processed' => 0,
			'simple_products'      => 0,
			'products_added'       => 0,
			'products_skipped'     => 0,
		);

		// Get published products with simpler query.
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);

		$product_ids          = get_posts( $args );
		$stats['total_found'] = count( $product_ids );
		$this->log( '🔍 Found ' . count( $product_ids ) . ' products to process', 'info' );

		// Log the actual product IDs for debugging.
		$this->log( '📋 Product IDs found: ' . implode( ', ', array_slice( $product_ids, 0, 10 ) ) . ( count( $product_ids ) > 10 ? '... (showing first 10)' : '' ), 'info' );

		foreach ( $product_ids as $product_id ) {
			// Additional debugging for product loading.
			$this->log( '🔍 Attempting to load product ID: ' . $product_id, 'debug' );

			// Check if wc_get_product function exists.
			if ( ! function_exists( 'wc_get_product' ) ) {
				$this->log( '❌ wc_get_product function does not exist!', 'error' );

				// Try to force load WooCommerce.
				if ( class_exists( 'WooCommerce' ) ) {
					WC();
					$this->log( '🔧 Attempted to initialize WooCommerce', 'debug' );
				}

				if ( ! function_exists( 'wc_get_product' ) ) {
					++$stats['could_not_load'];
					continue;
				}
			}

			// Try multiple approaches to get the product.
			$product = null;

			// Method 1: Standard WooCommerce function.
			$product = wc_get_product( $product_id );

			// Method 2: If that fails, try direct instantiation.
			if ( ! $product ) {
				$this->log( '🔄 Trying direct product instantiation for ID: ' . $product_id, 'debug' );

				$post = get_post( $product_id );
				if ( $post && $post->post_type === 'product' ) {
					// Try to create product object directly.
					$product_class = WC_Product_Factory::get_product_type( $product_id );
					if ( $product_class ) {
						$classname = 'WC_Product_' . $product_class;
						if ( class_exists( $classname ) ) {
							$product = new $classname( $product_id );
						}
					}
				}
			}

			// Method 3: If still fails, try generic WC_Product.
			if ( ! $product ) {
				$this->log( '🔄 Trying generic WC_Product for ID: ' . $product_id, 'debug' );

				if ( class_exists( 'WC_Product' ) ) {
					try {
						$product = new WC_Product( $product_id );
					} catch ( Exception $e ) {
						$this->log( '❌ Exception creating WC_Product: ' . $e->getMessage(), 'error' );
					}
				}
			}

			if ( ! $product ) {
				$this->log(
					'❌ Product ID ' . $product_id . ' could not be loaded',
					'warning',
					array(
						'wc_get_product_exists' => function_exists( 'wc_get_product' ),
						'product_post_exists'   => get_post( $product_id ) !== null,
						'product_post_type'     => get_post_type( $product_id ),
						'product_post_status'   => get_post_status( $product_id ),
					)
				);
				++$stats['could_not_load'];
				continue;
			}

			$this->log( '✅ Successfully loaded product ID: ' . $product_id . ' - ' . $product->get_name(), 'debug' );

			$this->log( '🔄 Processing product: ' . $product->get_name() . ' (ID: ' . $product_id . ', Type: ' . $product->get_type() . ', Status: ' . $product->get_status() . ', Visibility: ' . $product->get_catalog_visibility() . ')', 'debug' );

			// Skip hidden products.
			if ( $product->get_catalog_visibility() === 'hidden' ) {
				$this->log( '⚠️ Skipping hidden product: ' . $product->get_name(), 'debug' );
				++$stats['hidden_products'];
				continue;
			}

			// Handle variable products.
			if ( $product->is_type( 'variable' ) ) {
				$variations = $product->get_children();
				++$stats['variable_products'];
				$this->log( '🔀 Variable product has ' . count( $variations ) . ' variations: ' . $product->get_name(), 'debug' );

				foreach ( $variations as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( $variation && $variation->exists() ) {
						$this->log( '🔄 Processing variation: ' . $variation->get_name() . ' (ID: ' . $variation_id . ')', 'debug' );
						++$stats['variations_processed'];
						$product_data = $this->get_product_data( $variation, $product );
						if ( $product_data !== null ) {
							$products_data[] = $product_data;
							++$stats['products_added'];
							$this->log( '✅ Added variation to feed: ' . $variation->get_name(), 'debug' );
						} else {
							++$stats['products_skipped'];
							$this->log( '❌ Variation skipped: ' . $variation->get_name(), 'debug' );
						}
					}
				}
			} else {
				// Simple products, grouped products, etc.
				++$stats['simple_products'];
				if ( $product->exists() ) {
					$this->log( '🔄 Processing simple product: ' . $product->get_name(), 'debug' );
					$product_data = $this->get_product_data( $product );
					if ( $product_data !== null ) {
						$products_data[] = $product_data;
						++$stats['products_added'];
						$this->log( '✅ Added simple product to feed: ' . $product->get_name(), 'debug' );
					} else {
						++$stats['products_skipped'];
						$this->log( '❌ Simple product skipped: ' . $product->get_name(), 'debug' );
					}
				}
			}
		}

		$this->log( '📊 Product processing completed', 'info', $stats );
		$this->log( '🎯 Total products added to feed: ' . count( $products_data ), 'info' );

		return $products_data;
	}

	/**
	 * Get single product data
	 *
	 * @param WC_Product $product Product object
	 * @param WC_Product $parent_product Parent product for variations
	 * @return array|null
	 */
	private function get_product_data( $product, $parent_product = null ) {
		$parent = $parent_product ?: $product;

		$this->log( '=== Starting get_product_data for: ' . $product->get_name() . ' (ID: ' . $product->get_id() . ') ===', 'debug' );

		// Enhanced validation checks.
		if ( ! $product || ! $product->exists() ) {
			$this->log(
				'❌ Product does not exist or is invalid',
				'error',
				array(
					'product_id'     => $product ? $product->get_id() : 'null',
					'product_exists' => $product ? $product->exists() : false,
				)
			);
			return null;
		}

		// Check product status.
		if ( $product->get_status() !== 'publish' ) {
			$this->log(
				'⚠️ Product is not published, skipping',
				'warning',
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'status'       => $product->get_status(),
				)
			);
			return null;
		}

		// Check catalog visibility.
		$visibility = $product->get_catalog_visibility();
		if ( $visibility === 'hidden' ) {
			$this->log(
				'⚠️ Product is hidden from catalog, skipping',
				'warning',
				array(
					'product_id'   => $product->get_id(),
					'product_name' => $product->get_name(),
					'visibility'   => $visibility,
				)
			);
			return null;
		}

		// Get product image.
		$image_id  = $product->get_image_id() ?: $parent->get_image_id();
		$image_url = wp_get_attachment_image_url( $image_id, 'large' );
		if ( ! $image_url ) {
			$image_url = wc_placeholder_img_src( 'large' );
		}
		$this->log( 'Image URL: ' . $image_url );

		// Get categories.
		$categories      = $this->get_product_categories( $parent );
		$google_category = $this->get_google_product_category( $categories );
		$this->log( 'Categories: ' . implode( ', ', $categories ) );

		// Get brand.
		$brand = $this->get_product_brand( $parent );
		$this->log( 'Brand: ' . $brand );

		// Get availability.
		$availability = $this->get_product_availability( $product );
		$this->log( 'Availability: ' . $availability );

		// Get prices.
		$regular_price = $product->get_regular_price();
		$sale_price    = $product->get_sale_price();
		$currency      = get_woocommerce_currency();

		$this->log( 'Regular price: "' . $regular_price . '" (type: ' . gettype( $regular_price ) . ')' );
		$this->log( 'Sale price: "' . $sale_price . '" (type: ' . gettype( $sale_price ) . ')' );
		$this->log( 'Currency: ' . $currency );

		// More flexible price validation - check for any numeric value.
		$regular_price_numeric = is_numeric( $regular_price ) ? (float) $regular_price : 0;
		$sale_price_numeric    = is_numeric( $sale_price ) ? (float) $sale_price : 0;

		$has_regular_price = $regular_price_numeric > 0;
		$has_sale_price    = $sale_price_numeric > 0;

		$this->log( 'Price check: Regular="' . $regular_price . '" (numeric: ' . $regular_price_numeric . ', valid: ' . ( $has_regular_price ? 'yes' : 'no' ) . '), Sale="' . $sale_price . '" (numeric: ' . $sale_price_numeric . ', valid: ' . ( $has_sale_price ? 'yes' : 'no' ) . ')' );

		// Skip only if both prices are empty or invalid.
		if ( ! $has_regular_price && ! $has_sale_price ) {
			$this->log( 'SKIPPING: Product without any valid price: ' . $product->get_name() . ' (Regular: "' . $regular_price . '", Sale: "' . $sale_price . '")' );
			return null;
		}

		// If no regular price but has sale price, use sale price as regular.
		if ( ! $has_regular_price && $has_sale_price ) {
			$this->log( 'Using sale price as regular price for: ' . $product->get_name() . ' (Sale price: "' . $sale_price . '")' );
			$regular_price     = $sale_price_numeric;
			$sale_price        = ''; // Clear sale price since we're using it as regular
			$has_regular_price = true;
			$has_sale_price    = false;
		}

		// Keep original sale price if both regular and sale prices exist.
		if ( $has_regular_price && $has_sale_price ) {
			$this->log( 'Product has both regular and sale price: ' . $product->get_name() . ' (Regular: "' . $regular_price . '", Sale: "' . $sale_price . '")' );
			// Keep both prices as they are.
		}

		// Final validation - ensure we have a valid regular price.
		$final_regular_numeric = is_numeric( $regular_price ) ? (float) $regular_price : 0;
		if ( $final_regular_numeric <= 0 ) {
			$this->log( 'SKIPPING: Product still without valid regular price after processing: ' . $product->get_name() . ' (Final regular price: "' . $regular_price . '", numeric: ' . $final_regular_numeric . ')' );
			return null;
		}

		$this->log( '✅ Product passed price validation: ' . $product->get_name() . ' (Final regular: "' . $regular_price . '", Final sale: "' . $sale_price . '")' );

		// Format prices for Google (with currency) and custom format (numbers only).
		$price_formatted      = $regular_price . ' ' . $currency;
		$sale_price_formatted = $sale_price ? ( $sale_price . ' ' . $currency ) : '';
		$this->log( 'Formatted price: ' . $price_formatted );

		// Get MPN and GTIN for identifier_exists check.
		$mpn = $product->get_sku();
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Meta query necessary for product data
		$gtin = get_post_meta( $product->get_id(), '_gtin', true );
		$this->log( 'SKU/MPN: ' . $mpn );
		$this->log( 'GTIN: ' . $gtin );

		$data = array(
			'id'                      => $product->get_id(),
			'title'                   => $product->get_name(),
			'description'             => $this->get_product_description( $product, $parent ),
			'link'                    => get_permalink( $parent->get_id() ),
			'image_link'              => $image_url,
			'availability'            => $availability,
			'price'                   => $price_formatted,
			'sale_price'              => $sale_price_formatted,
			'brand'                   => $brand,
			'condition'               => 'new',
			'mpn'                     => $mpn,
			'gtin'                    => $gtin,
			'google_product_category' => $google_category,
			'product_type'            => implode( ' > ', $categories ),
			'additional_image_links'  => $this->get_additional_images( $product, $parent ),
			'item_group_id'           => $parent_product ? $parent_product->get_id() : $product->get_id(),
			'identifier_exists'       => ( empty( $mpn ) && empty( $gtin ) ) ? 'false' : 'true',
		);

		$this->log( 'SUCCESS: Product data created for: ' . $product->get_name() );
		$this->log( '=== End get_product_data ===' );

		return apply_filters( 'activetrail_product_feed_item', $data, $product, $parent );
	}

	/**
	 * Get product categories
	 *
	 * @param WC_Product $product Product object
	 * @return array
	 */
	private function get_product_categories( $product ) {
		$categories = array();
		$terms      = wp_get_post_terms( $product->get_id(), 'product_cat' );

		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = $term->name;
			}
		}

		return $categories;
	}

	/**
	 * Get Google product category
	 *
	 * @param array $categories Product categories
	 * @return string
	 */
	private function get_google_product_category( $categories ) {
		// This is a simplified mapping - in a real implementation,.
		// you'd want to map WooCommerce categories to Google's taxonomy.
		if ( empty( $categories ) ) {
			return '';
		}

		$category_mappings = array(
			'clothing'    => 'Apparel & Accessories',
			'electronics' => 'Electronics',
			'books'       => 'Media > Books',
			'home'        => 'Home & Garden',
			'sports'      => 'Sporting Goods',
			'toys'        => 'Toys & Games',
			'health'      => 'Health & Beauty',
		);

		foreach ( $categories as $category ) {
			$category_lower = strtolower( $category );
			foreach ( $category_mappings as $key => $google_cat ) {
				if ( strpos( $category_lower, $key ) !== false ) {
					return $google_cat;
				}
			}
		}

		return $categories[0]; // Fallback to first category
	}

	/**
	 * Get product brand
	 *
	 * @param WC_Product $product Product object
	 * @return string
	 */
	private function get_product_brand( $product ) {
		// Try to get brand from various sources.
		$brand = '';

		// Check for brand taxonomy.
		$brand_terms = get_the_terms( $product->get_id(), 'product_brand' );
		if ( $brand_terms && ! is_wp_error( $brand_terms ) ) {
			$brand = $brand_terms[0]->name;
		}

		// Check for brand meta field.
		if ( empty( $brand ) ) {
			$brand = get_post_meta( $product->get_id(), '_brand', true );
		}

		// Fallback to site name.
		if ( empty( $brand ) ) {
			$brand = get_bloginfo( 'name' );
		}

		return $brand;
	}

	/**
	 * Get product availability
	 *
	 * @param WC_Product $product Product object
	 * @return string
	 */
	private function get_product_availability( $product ) {
		if ( ! $product->is_in_stock() ) {
			return 'out of stock';
		}

		if ( $product->is_on_backorder() ) {
			return 'preorder';
		}

		return 'in stock';
	}

	/**
	 * Get product description
	 *
	 * @param WC_Product $product Product object
	 * @param WC_Product $parent Parent product
	 * @return string
	 */
	private function get_product_description( $product, $parent ) {
		$description = $product->get_description();

		if ( empty( $description ) ) {
			$description = $parent->get_description();
		}

		if ( empty( $description ) ) {
			$description = $product->get_short_description();
		}

		if ( empty( $description ) ) {
			$description = $parent->get_short_description();
		}

		// Fallback to product name if no description.
		if ( empty( $description ) ) {
			$description = $product->get_name();
		}

		// Clean up description.
		$description = wp_strip_all_tags( $description );
		$description = str_replace( array( "\r", "\n", "\t" ), ' ', $description );
		$description = preg_replace( '/\s+/', ' ', $description );
		$description = trim( $description );

		// Limit length.
		if ( strlen( $description ) > 5000 ) {
			$description = substr( $description, 0, 4997 ) . '...';
		}

		return $description;
	}

	/**
	 * Get additional product images
	 *
	 * @param WC_Product $product Product object
	 * @param WC_Product $parent Parent product
	 * @return array
	 */
	private function get_additional_images( $product, $parent ) {
		$images = array();

		// Get gallery images from parent product.
		$gallery_ids = $parent->get_gallery_image_ids();

		foreach ( $gallery_ids as $image_id ) {
			$image_url = wp_get_attachment_image_url( $image_id, 'large' );
			if ( $image_url ) {
				$images[] = $image_url;
			}
		}

		return array_slice( $images, 0, 10 ); // Limit to 10 additional images
	}

	/**
	 * Get product tags
	 *
	 * @param WC_Product $product Product object
	 * @return array
	 */
	private function get_product_tags( $product ) {
		$tags = array();

		if ( ! $product ) {
			return $tags;
		}

		$terms = wp_get_post_terms( $product->get_id(), 'product_tag' );

		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			foreach ( $terms as $term ) {
				$tags[] = $term->name;
			}
		}

		return $tags;
	}

	/**
	 * Log message using the enhanced logger
	 *
	 * @param string $message Log message
	 * @param string $level Log level
	 * @param array  $data Additional data to log
	 */
	private function log( $message, $level = 'info', $data = array() ) {
		// Use the enhanced logger if available.
		if ( function_exists( 'activetrail_logger' ) ) {
			$logger = activetrail_logger();

			// Map old level names to new constants.
			$level_map = array(
				'info'    => ActiveTrail_Logger::LEVEL_INFO,
				'debug'   => ActiveTrail_Logger::LEVEL_DEBUG,
				'warning' => ActiveTrail_Logger::LEVEL_WARNING,
				'error'   => ActiveTrail_Logger::LEVEL_ERROR,
			);

			$mapped_level = isset( $level_map[ $level ] ) ? $level_map[ $level ] : ActiveTrail_Logger::LEVEL_INFO;
			$logger->product_feed( $message, $mapped_level, $data );
		} else {
			// Fallback to old logging method (only if logger is not available).
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Fallback when logger unavailable
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Fallback when logger unavailable
				error_log( sprintf( '[ActiveTrail Product Feed] [%s] %s', strtoupper( $level ), $message ) );

				if ( ! empty( $data ) ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Fallback when logger unavailable
					error_log( sprintf( '[ActiveTrail Product Feed] [%s] Data: %s', strtoupper( $level ), wp_json_encode( $data ) ) );
				}
			}
		}
	}
}
