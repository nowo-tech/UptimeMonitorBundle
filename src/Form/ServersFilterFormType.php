<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Form;

use Nowo\FormKitBundle\Attribute\FormKitConfig;
use Nowo\UptimeMonitorBundle\Servers\ServersBreach;
use Nowo\UptimeMonitorBundle\Servers\ServerStatus;
use Override;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Filters of the servers overview (since 1.41, REQ-TWIG-005): name, status and threshold breached. A GET form without
 * CSRF whose choices are the whitelisted enum values; the controller reads nothing the choices do not list.
 *
 * @extends AbstractUptimeFormType<mixed>
 */
#[FormKitConfig('uptime_monitor')]
final class ServersFilterFormType extends AbstractUptimeFormType
{
    /**
     * Adds the filter fields.
     *
     * @param array<string, mixed> $options Form options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('q', SearchType::class, [
                'label'    => 'servers.filter.name',
                'required' => false,
                'attr'     => ['maxlength' => 100, 'autocomplete' => 'off'],
            ])
            ->add('status', ChoiceType::class, [
                'label'       => 'servers.filter.status',
                'required'    => false,
                'placeholder' => 'servers.filter.any',
                'choices'     => self::choices(ServerStatus::cases(), 'servers.status.'),
            ])
            ->add('breach', ChoiceType::class, [
                'label'       => 'servers.filter.breach',
                'required'    => false,
                'placeholder' => 'servers.filter.any',
                'choices'     => self::choices(ServersBreach::cases(), 'servers.breach.'),
            ]);
    }

    /**
     * A GET form without CSRF protection.
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'method'          => 'GET',
            'csrf_protection' => false,
        ]);
    }

    /**
     * Returns an empty block prefix so the fields are submitted flat (`q`, `status`, `breach`).
     */
    #[Override]
    public function getBlockPrefix(): string
    {
        return '';
    }

    /**
     * @param list<ServersBreach|ServerStatus> $cases
     *
     * @return array<string, string> translation key => value
     */
    private static function choices(array $cases, string $prefix): array
    {
        $choices = [];
        foreach ($cases as $case) {
            $choices[$prefix . $case->value] = $case->value;
        }

        return $choices;
    }
}
