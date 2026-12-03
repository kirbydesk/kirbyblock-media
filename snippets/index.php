<?php

// Config
$config   = pwConfig::load('pwmedia');
$settings = $config['content'];

// Custom Background
pwSnippet::customCss($block);

// Section + Grid open
echo pwSnippet::sectionOpen('media', $block, $settings);
echo pwSnippet::gridOpen($block);

// Tagline
if (!empty($settings['tagline'])):
	snippet('tagline', ['content' => $block]);
endif;

// Heading
if (!empty($settings['heading'])):
	snippet('heading', ['content' => $block]);
endif;

// Editor
if (!empty($settings['editor'])):
	snippet('editor', ['content' => $block]);
endif;

// to the edges: the medium after the grid, over the block's whole width
$edge = $block->mediawidth()->value() === 'edge';
if ($edge):
	echo pwSnippet::gridClose();
	echo '<div data-edge>';
endif;

// Media (the gallery: this block's own)
if ($block->mediatype()->value() === 'gallery'):
	snippet('blocks/pwmedia-gallery', ['content' => $block]);
else:
	snippet('media', ['content' => $block, 'edge' => $edge]);
endif;

// Close
echo $edge ? '</div>' : pwSnippet::gridClose();
echo pwSnippet::sectionClose();
