<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @link https://codex.wordpress.org/Creating_an_Error_404_Page
 *
 * @package pokolenie
 */

get_header();
?>

	<main>

		<div class = "container">
			<div class = "main-404">
				<img src = "<?php echo get_template_directory_uri(). '/assets/images/404.gif'?>">
				<h1>
					404
				</h1>
				<p>
					К сожалению, такой страницы не существует. 
				</p>
				<a href = "/">На главную</a>
			</div>
		</div>
	</main>

<?php
get_footer();
