<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Form;

use Nowo\UptimeMonitorBundle\Form\ServersFilterFormType;
use Nowo\UptimeMonitorBundle\Tests\Support\FormKitTestSupport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;

use function array_keys;

#[CoversClass(ServersFilterFormType::class)]
final class ServersFilterFormTypeTest extends TestCase
{
    /**
     * @param array<string, mixed> $query
     *
     * @return FormInterface<mixed>
     */
    private function submit(array $query): FormInterface
    {
        $form = Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addType(FormKitTestSupport::withMerger(new ServersFilterFormType()))
            ->getFormFactory()
            ->create(ServersFilterFormType::class);
        $form->handleRequest(Request::create('/servers', 'GET', $query));

        return $form;
    }

    public function testItIsAFlatGetFormWithoutCsrfOfTheWhitelistedChoices(): void
    {
        $form = $this->submit([]);

        self::assertSame('GET', $form->getConfig()->getMethod());
        self::assertSame('', $form->getName());
        self::assertSame(['q', 'status', 'breach'], array_keys($form->all()));
        self::assertSame(['servers.status.no_data' => 'no_data', 'servers.status.down' => 'down', 'servers.status.degraded' => 'degraded', 'servers.status.up' => 'up', 'servers.status.paused' => 'paused'], $form->get('status')->getConfig()->getOption('choices'));
        self::assertSame(['servers.breach.any' => 'any', 'servers.breach.cpu' => 'cpu', 'servers.breach.memory' => 'memory', 'servers.breach.disk' => 'disk'], $form->get('breach')->getConfig()->getOption('choices'));
        self::assertSame('NowoUptimeMonitorBundle', $form->getConfig()->getOption('translation_domain'));
    }

    public function testAKnownValueIsValidAndAnythingElseIsNot(): void
    {
        $ok = $this->submit(['status' => 'down', 'breach' => 'disk', 'q' => 'web']);
        self::assertTrue($ok->isSubmitted() && $ok->isValid());
        self::assertSame('down', $ok->get('status')->getData());
        self::assertSame('web', $ok->get('q')->getData());

        $bad = $this->submit(['status' => 'x; DROP TABLE y']);
        self::assertTrue($bad->isSubmitted());
        self::assertFalse($bad->isValid());
    }
}
