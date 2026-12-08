<?php
namespace Rhymix\Modules\Stack_cinema\Controllers;

/** Render the shared management UI inside the gallery layout. */
class Manage extends Admin
{
	/** Require a site administrator and a genuine gallery instance. */
	public function dispStack_cinemaManage(): object
	{
		if (!\Rhymix\Modules\Stack_cinema\Models\Access::admin() && !in_array(true, \Rhymix\Modules\Stack_cinema\Models\Access::grants(), true))
		{
			return new \BaseObject(-1, 'msg_not_permitted');
		}
		if (($this->module_info->module ?? '') !== 'stack_cinema' || empty($this->module_info->mid))
		{
			return new \BaseObject(-1, 'msg_invalid_request');
		}
		\Context::set('cinema_manage_mid', $this->module_info->mid);
		$rawPage = \Context::get('gallery_page');
		\Context::set('cinema_return_page', is_scalar($rawPage) ? max(1, (int) $rawPage) : 1);
		$category = \Context::get('gallery_category');
		\Context::set('cinema_return_category', is_string($category) && ($category === 'unclassified' || preg_match('/^[a-f0-9]{32}$/D', $category)) ? $category : '');
		\Context::setBrowserTitle('Stack Cinema 관리');
		return $this->dispStack_cinemaAdminConfig();
	}
}
