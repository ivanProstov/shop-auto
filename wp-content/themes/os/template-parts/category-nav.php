<?php
/**
 * Полное дерево рубрик каталога.
 * По умолчанию все ветки свёрнуты; на дочерней рубрике раскрыт только путь от корня.
 *
 * @package Os
 */

defined( 'ABSPATH' ) || exit;

$term         = os_current_product_cat();
$current_id   = $term ? (int) $term->term_id : 0;
$ancestor_ids = $term ? os_product_cat_nav_ancestor_ids( $term ) : array();
$open_ids     = $term ? os_product_cat_nav_open_ids( $term ) : array();
$roots        = os_product_cat_children(
	0,
	array(
		'include_hidden_in_grid' => true,
	)
);

if ( ! $roots ) {
	return;
}
?>
<nav class="cat-nav" data-cat-nav aria-label="<?php esc_attr_e( 'Рубрики каталога', 'os' ); ?>">
	<button class="cat-nav__toggle" type="button" data-cat-nav-toggle aria-expanded="false" aria-label="<?php esc_attr_e( 'Развернуть рубрики на всю ширину', 'os' ); ?>">
		<span class="cat-nav__label"><?php esc_html_e( 'Рубрики', 'os' ); ?></span>
		<span class="cat-nav__icon" aria-hidden="true">
			<svg class="cat-nav__icon-expand" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<path d="M9 3H3v6"></path>
				<path d="M3 3l7 7"></path>
				<path d="M15 21h6v-6"></path>
				<path d="M21 21l-7-7"></path>
			</svg>
			<svg class="cat-nav__icon-collapse" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<path d="M3 9h6V3"></path>
				<path d="M10 10L3 3"></path>
				<path d="M21 15h-6v6"></path>
				<path d="M14 14l7 7"></path>
			</svg>
		</span>
	</button>
	<?php os_render_product_cat_nav_tree( $roots, $current_id, $open_ids, $ancestor_ids ); ?>
	<button class="cat-nav__more" type="button" data-cat-nav-more hidden><?php esc_html_e( 'Свернуть', 'os' ); ?></button>
</nav>
<script>
(function () {
	var nav = document.querySelector("[data-cat-nav]");
	var expanded = false;
	try { expanded = window.localStorage.getItem("os.catNavExpanded") === "1"; } catch (error) {}
	if (nav) {
		nav.classList.toggle("is-expanded", expanded);
		var toggle = nav.querySelector("[data-cat-nav-toggle]");
		var more = nav.querySelector("[data-cat-nav-more]");
		if (toggle) {
			toggle.setAttribute("aria-expanded", String(expanded));
			toggle.setAttribute("aria-label", expanded ? "Свернуть рубрики" : "Развернуть рубрики на всю ширину");
		}
		if (more) more.hidden = !expanded;
	}
	var raw;
	try { raw = sessionStorage.getItem("os.catNavScroll"); } catch (error) { return; }
	if (!raw) return;
	var data;
	try { data = JSON.parse(raw); } catch (error) { return; }
	var list = document.querySelector(".cat-tree__list--root");
	if (list && data && typeof data.listY === "number") list.scrollTop = data.listY;
})();
</script>
