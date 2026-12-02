<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Support;

use Nowo\UptimeMonitorBundle\Form\BackupImportFormType;
use Nowo\UptimeMonitorBundle\Form\CsrfActionFormType;
use Nowo\UptimeMonitorBundle\Form\MonitorFormType;
use Nowo\UptimeMonitorBundle\Form\MonitorSearchFormType;
use Nowo\UptimeMonitorBundle\Form\ServersFilterFormType;
use Nowo\UptimeMonitorBundle\Form\SettingsAppearanceFormType;
use Nowo\UptimeMonitorBundle\Form\SettingsGeneralFormType;
use Nowo\UptimeMonitorBundle\Form\SettingsHistoryFormType;
use Nowo\UptimeMonitorBundle\Form\SettingsReverseProxyFormType;
use Nowo\UptimeMonitorBundle\Form\SettingsStatusPageFormType;
use Nowo\UptimeMonitorBundle\Form\TagFormType;
use Nowo\UptimeMonitorBundle\Form\TenantFormType;
use Nowo\UptimeMonitorBundle\Tests\Support\FormKitTestSupport;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validation;
use Twig\Environment;

trait ControllerContainerTrait
{
    /** @var array<string, mixed> Variables of the last template the bound controller rendered */
    protected array $renderedContext = [];

    /** @var list<array{string, array<string, mixed>}> Route and parameters of every URL the bound controller generated */
    protected array $generatedUrls = [];

    protected function bindController(AbstractController $controller, bool $csrfValid = true, ?Request $request = null): void
    {
        $router              = $this->createMock(UrlGeneratorInterface::class);
        $this->generatedUrls = [];
        $router->method('generate')->willReturnCallback(
            function (string $route, array $parameters = []): string {
                $this->generatedUrls[] = [$route, $parameters];

                return '/generated/' . $route . (isset($parameters['return']) ? '?return=' . $parameters['return'] : '');
            },
        );

        $twig = $this->createMock(Environment::class);
        $twig->method('render')->willReturnCallback(function (string $name, array $context = []): string {
            $this->renderedContext = $context;

            return 'rendered';
        });

        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn($csrfValid);

        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addExtension(new CsrfExtension($csrf))
            ->addType(FormKitTestSupport::withMerger(new MonitorFormType()))
            ->addType(FormKitTestSupport::withMerger(new TenantFormType()))
            ->addType(FormKitTestSupport::withMerger(new TagFormType()))
            ->addType(FormKitTestSupport::withMerger(new SettingsGeneralFormType()))
            ->addType(FormKitTestSupport::withMerger(new SettingsAppearanceFormType()))
            ->addType(FormKitTestSupport::withMerger(new SettingsHistoryFormType()))
            ->addType(FormKitTestSupport::withMerger(new SettingsReverseProxyFormType()))
            ->addType(FormKitTestSupport::withMerger(new SettingsStatusPageFormType()))
            ->addType(FormKitTestSupport::withMerger(new CsrfActionFormType()))
            ->addType(FormKitTestSupport::withMerger(new BackupImportFormType()))
            ->addType(FormKitTestSupport::withMerger(new MonitorSearchFormType()))
            ->addType(FormKitTestSupport::withMerger(new ServersFilterFormType()))
            ->getFormFactory();

        $container = new Container();
        $container->set('router', $router);
        $container->set('twig', $twig);
        $container->set('form.factory', $formFactory);
        $container->set('security.csrf.token_manager', $csrf);
        $requestStack = new RequestStack();
        if ($request instanceof Request) {
            $session = new Session(new MockArraySessionStorage());
            $request->setSession($session);
            $requestStack->push($request);
        }
        $container->set('request_stack', $requestStack);

        $controller->setContainer($container);
    }
}
