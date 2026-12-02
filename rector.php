<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/src', __DIR__ . '/tests'])
    ->withSkip([
        __DIR__ . '/demo',
        // 1.35: the constructor parameter keeps its name `$monitor` (named-argument BC) while the property behind the
        // deprecated `monitor` accessor has another name, so promotion would rename the parameter.
        ClassPropertyAssignToConstructorPromotionRector::class => [__DIR__ . '/src/Event/MonitorQuotaCheckEvent.php'],
        // The empty `index()` of the test's dummy controller is the callable the subscriber inspects.
        RemoveEmptyClassMethodRector::class => [__DIR__ . '/tests/Unit/EventSubscriber/UptimeMonitorAccessSubscriberTest.php'],
    ])
    ->withPhpSets(php82: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    );
