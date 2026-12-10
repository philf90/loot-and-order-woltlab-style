<?php

namespace wcf\data\lootandorder\application;

use wcf\data\DatabaseObjectEditor;

/**
 * @method static Application create(array $parameters = [])
 * @method Application getDecoratedObject()
 * @mixin Application
 * @extends DatabaseObjectEditor<Application>
 * @license MIT
 */
class ApplicationEditor extends DatabaseObjectEditor
{
    protected static $baseClass = Application::class;
}
