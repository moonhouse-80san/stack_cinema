<?php
namespace Rhymix\Modules\Stack_cinema\Controllers;

use Rhymix\Modules\Stack_cinema\Models\Config;
use Rhymix\Modules\Stack_cinema\Models\Gallery as Catalogue;

/** Public gallery and visitor-triggered refresh. */
class Gallery extends Base
{
	/** Render the local catalogue before any external request. */
	public function dispStack_cinemaGallery(): object
	{
		$installed = !(new Install())->checkUpdate(false);
		$rawPage = \Context::get('page');
		$display = Config::display();
		\Context::set('cinema_display', $display);
		$categories = \Rhymix\Modules\Stack_cinema\Models\Categories::all();
		$rawCategory = \Context::get('sc_category');
		$category = $display->categories && $categories && is_string($rawCategory) ? $rawCategory : '';
		if ($category !== 'unclassified' && !in_array($category, array_column($categories, 'category_id'), true)) $category = '';
		\Context::set('cinema_categories', $categories);
		\Context::set('cinema_category', $category);
		\Context::set('cinema_category_counts', $installed && $categories && $display->categories ? Catalogue::page(1, true, '', '', '', Catalogue::PAGE_SIZE, '', true) : []);
		[$rows, $page, $pages, $count] = $installed
			? Catalogue::page(is_scalar($rawPage) ? (int) $rawPage : 1, true, '', '', '', $display->page_size, $category) : [[], 1, 1, 0];
		\Context::set('cinema_rows', $rows);
		\Context::set('cinema_page', $page);
		\Context::set('cinema_pages', $pages);
		\Context::set('cinema_refresh', $installed && !empty(Config::get()->api_key) && Catalogue::due());
		$instance = ($this->module_info->module ?? '') === 'stack_cinema' && !empty($this->module_info->module_srl);
		\Context::set('cinema_can_manage', in_array(true, \Rhymix\Modules\Stack_cinema\Models\Access::grants(), true));
		\Context::set('cinema_mid', $instance ? $this->module_info->mid : '');
		if (!$instance)
		{
			$this->module_info = clone $this->module_info;
			$this->module_info->layout_srl = -1;
			$this->module_info->mlayout_srl = -1;
			$this->module_info->site_srl = (int) (\Context::get('site_module_info')->site_srl ?? 0);
		}
		\Context::setBrowserTitle($instance ? $this->module_info->browser_title : '영상 갤러리 / Stack Cinema');
		$this->setTemplatePath(\RX_BASEDIR . 'modules/stack_cinema/skins/default');
		$this->setTemplateFile('index');
		return new \BaseObject();
	}

	/** Run a single due batch outside the gallery render request. */
	public function procStack_cinemaRefresh(): object
	{
		if (!(new Install())->checkUpdate(false))
		{
			$this->add('cinema_pending', Catalogue::refresh((string) (Config::get()->api_key ?? '')));
		}
		return new \BaseObject();
	}
}
