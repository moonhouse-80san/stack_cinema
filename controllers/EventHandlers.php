<?php
namespace Rhymix\Modules\Stack_cinema\Controllers;

/** Expose Stack Cinema in Rhymix's standard menu editor. */
class EventHandlers extends Base
{
	/** Allow administrators to create the first gallery instance. */
	public function addMenuType(&$modules): \BaseObject
	{
		if (is_array($modules) && !in_array('stack_cinema', $modules, true))
		{
			$modules[] = 'stack_cinema';
		}
		return new \BaseObject();
	}
}
