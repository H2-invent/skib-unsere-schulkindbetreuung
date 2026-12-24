<?php

declare(strict_types=1);

namespace App\Tests\Service\Gebuehrenbescheid;

use Twig\Error\Error;
use App\Entity\Stadt;
use App\Service\Gebuehrenbescheid\PrintGebuehrenbescheidService;
use App\Service\TemplatePreview\PreviewFixtureFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class PrintGebuehrenbescheidServiceTest extends KernelTestCase
{
    /**
     * hasTemplate() reports whether the CITY authored a template. It does not gate rendering — an empty field
     * still yields the built-in default layout, see the fallback test below.
     */
    public function testEmptyAndWhitespaceOnlyTemplatesAreNotConsideredPresent(): void
    {
        self::bootKernel();
        $service = self::getContainer()->get(PrintGebuehrenbescheidService::class);

        self::assertFalse($service->hasTemplate($this->stadt(null), 'de'), 'null template');
        self::assertFalse($service->hasTemplate($this->stadt(''), 'de'), 'empty template');
        // What the WYSIWYG editor leaves behind in a field the admin has visually emptied.
        self::assertFalse($service->hasTemplate($this->stadt('<p><br></p>'), 'de'), 'editor leftovers');
        self::assertTrue($service->hasTemplate($this->stadt('<p>Bescheid</p>'), 'de'));
    }

    /**
     * Cities normally have en/fr translation rows even when only the German template is filled, so
     * Doctrine-Behaviors' own translate() fallback does not kick in and the service has to fall back itself.
     */
    public function testAnUnfilledLocaleFallsBackToTheGermanTemplate(): void
    {
        self::bootKernel();
        $service = self::getContainer()->get(PrintGebuehrenbescheidService::class);

        $stadt = $this->stadt('<p>Deutscher Bescheid</p>');
        // The empty row that makes the built-in fallback a no-op.
        $stadt->translate('fr')->setPdftemplateGebuehrenbescheid(null);
        $stadt->mergeNewTranslations();

        self::assertTrue($service->hasTemplate($stadt, 'fr'), 'fr must fall back to the de template');

        $fixtureFactory = self::getContainer()->get(PreviewFixtureFactory::class);
        $fixture = $fixtureFactory->create();
        $pdf = $service->render(
            $stadt,
            $fixture->kind,
            $fixture->eltern,
            $fixture->organisation,
            $fixtureFactory->createStubFeeSummary(),
            'fr',
        );

        self::assertStringStartsWith('%PDF-', $pdf);
    }

    public function testRendersACityAuthoredTemplateIntoAPdf(): void
    {
        self::bootKernel();
        $service = self::getContainer()->get(PrintGebuehrenbescheidService::class);
        $fixtureFactory = self::getContainer()->get(PreviewFixtureFactory::class);

        $fixture = $fixtureFactory->create();
        $pdf = $service->render(
            $this->stadt('<h1>Gebuehrenbescheid {{ gebuehren.gesamt }} fuer {{ kind.vorname }}</h1>'),
            $fixture->kind,
            $fixture->eltern,
            $fixture->organisation,
            $fixtureFactory->createStubFeeSummary(),
            'de',
        );

        self::assertStringStartsWith('%PDF-', $pdf);
    }

    public function testFallsBackToTheBuiltInLayoutWhenNoTemplateIsAuthored(): void
    {
        self::bootKernel();
        $service = self::getContainer()->get(PrintGebuehrenbescheidService::class);
        $fixtureFactory = self::getContainer()->get(PreviewFixtureFactory::class);

        $fixture = $fixtureFactory->create();
        $pdf = $service->render(
            $this->stadt(''),
            $fixture->kind,
            $fixture->eltern,
            $fixture->organisation,
            $fixtureFactory->createStubFeeSummary(),
            'de',
        );

        self::assertStringStartsWith('%PDF-', $pdf);
    }

    /**
     * 84.00 (positions) - 8.40 (city formula) - 15.12 (Familienpass) = 60.48: the printed rows have to add up.
     */
    public function testTheBuiltInLayoutListsEveryDiscount(): void
    {
        self::bootKernel();
        $fixtureFactory = self::getContainer()->get(PreviewFixtureFactory::class);
        $fixture = $fixtureFactory->create();

        $html = self::getContainer()->get('twig')->render('pdf/gebuehrenbescheid.html.twig', [
            'template' => '',
            'stadt' => $this->stadt(''),
            'kind' => $fixture->kind,
            'eltern' => $fixture->eltern,
            'organisation' => $fixture->organisation,
            'gebuehren' => $fixtureFactory->createStubFeeSummary(),
            'datum' => new \DateTimeImmutable(),
        ]);
        $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html)));

        self::assertStringContainsString('Gebühr vor Ermäßigung 84,00 € 924,00 €', $text);
        self::assertStringContainsString('Ermäßigung -8,40 € -92,40 €', $text);
        self::assertStringContainsString('Familienpass -15,12 € -166,32 €', $text);
        self::assertStringContainsString('Summe Gebühren 60,48 € 665,28 €', $text);
    }

    /**
     * A broken city template must surface as an exception so that AnmeldeEmailService can swallow it and still
     * send the confirmation mail.
     */
    public function testABrokenTemplateThrows(): void
    {
        self::bootKernel();
        $service = self::getContainer()->get(PrintGebuehrenbescheidService::class);
        $fixtureFactory = self::getContainer()->get(PreviewFixtureFactory::class);

        $fixture = $fixtureFactory->create();

        $this->expectException(Error::class);
        $service->render(
            $this->stadt('{% if %}'),
            $fixture->kind,
            $fixture->eltern,
            $fixture->organisation,
            $fixtureFactory->createStubFeeSummary(),
            'de',
        );
    }

    /**
     * Deliberately without a logo, so the renderer never reads from Flysystem.
     */
    private function stadt(?string $template): Stadt
    {
        $stadt = new Stadt();
        $stadt->setName('Musterstadt');
        $stadt->setAdresse('Rathausplatz 1');
        $stadt->setPlz('12345');
        $stadt->setOrt('Musterstadt');
        $stadt->setTelefon('0123456789');
        $stadt->setEmail('stadt@example.com');
        $stadt->translate('de')->setPdftemplateGebuehrenbescheid($template);
        $stadt->mergeNewTranslations();

        return $stadt;
    }
}
