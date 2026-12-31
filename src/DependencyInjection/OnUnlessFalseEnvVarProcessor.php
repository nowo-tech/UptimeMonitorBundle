<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\DependencyInjection;

use Closure;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\EnvPlaceholderParameterBag;

use function in_array;
use function is_string;
use function preg_match;
use function preg_replace;
use function strtolower;
use function trim;

/**
 * `%env(nowo_uptime_monitor_on:NAME)%`: a protection given as an environment variable. It is off only when the variable
 * says so (`0`, `false`, `no`, `off`). Empty text and any other text keep it on, where Symfony's `bool:` reads both as
 * `false`.
 */
final class OnUnlessFalseEnvVarProcessor implements EnvVarProcessorInterface
{
    private const PREFIX = 'nowo_uptime_monitor_on';

    /**
     * The option as it is, or, when it is an environment variable, the same variable read by this processor.
     */
    public static function protect(ContainerBuilder $container, mixed $value): mixed
    {
        $bag = $container->getParameterBag();
        if (!is_string($value) || !$bag instanceof EnvPlaceholderParameterBag) {
            return $value;
        }

        foreach ($bag->getEnvPlaceholders() as $variable => $placeholders) {
            // With `not:` the protection is already on for empty and unknown text.
            if (!in_array($value, $placeholders, true) || preg_match('/(^|:)not:/', (string) $variable) === 1) {
                continue;
            }
            $container->register(self::class, self::class)->addTag('container.env_var_processor');

            return '%env(' . self::PREFIX . ':' . preg_replace('/(^|:)bool:/', '$1', (string) $variable) . ')%';
        }

        return $value;
    }

    /**
     * Whether the protection is on: false only for `0`, `false`, `no` or `off`.
     */
    public function getEnv(string $prefix, string $name, Closure $getEnv): bool
    {
        $value = $getEnv($name);

        return is_string($value) ? !in_array(strtolower(trim($value)), ['0', 'false', 'no', 'off'], true) : $value !== false && $value !== 0;
    }

    /**
     * The prefix of this processor and the type it gives.
     *
     * @return array<string, string>
     */
    public static function getProvidedTypes(): array
    {
        return [self::PREFIX => 'bool'];
    }
}
