<?php
/**
 * Created by PhpStorm.
 * User: Emanuel
 * Date: 17.09.2019
 * Time: 20:29
 */

namespace App\Form\Type;


use A2lix\TranslationFormBundle\Form\Type\TranslationsType;
use App\Entity\File;
use App\Entity\Stadt;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichImageType;

class StadtType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {

        $stadt = $options['data'];
        if ($stadt->getTranslations()->isEmpty()) {
            $stadt->translate('de')->setInfoText('');
            $stadt->translate('en')->setInfoText('');
            $stadt->translate('fr')->setInfoText('');
            $stadt->translate('de')->setAgb('');
            $stadt->translate('en')->setAgb('');
            $stadt->translate('fr')->setAgb('');
            $stadt->translate('de')->setDatenschutz('');
            $stadt->translate('en')->setDatenschutz('');
            $stadt->translate('fr')->setDatenschutz('');
            $stadt->translate('de')->setCatererInfo('');
            $stadt->translate('en')->setCatererInfo('');
            $stadt->translate('fr')->setCatererInfo('');
            $stadt->translate('de')->setCareBlockInfo('');
            $stadt->translate('en')->setCareBlockInfo('');
            $stadt->translate('fr')->setCareBlockInfo('');

            $stadt->translate('de')->setSettingGehaltsklassenHelp('');
            $stadt->translate('en')->setSettingGehaltsklassenHelp('');
            $stadt->translate('fr')->setSettingGehaltsklassenHelp('');

            $stadt->translate('de')->setSettingKinderimKigaHelp('');
            $stadt->translate('en')->setSettingKinderimKigaHelp('');
            $stadt->translate('fr')->setSettingKinderimKigaHelp('');

            $stadt->translate('de')->setSettingsAnzahlKindergeldempfangerHelp('');
            $stadt->translate('en')->setSettingsAnzahlKindergeldempfangerHelp('');
            $stadt->translate('fr')->setSettingsAnzahlKindergeldempfangerHelp('');

            $stadt->translate('de')->setSettingsSozielHilfeEmpfangerHelp('');
            $stadt->translate('en')->setSettingsSozielHilfeEmpfangerHelp('');
            $stadt->translate('fr')->setSettingsSozielHilfeEmpfangerHelp('');

            $stadt->translate('de')->setSettingsweiterePersonenberechtigteHelp('');
            $stadt->translate('en')->setSettingsweiterePersonenberechtigteHelp('');
            $stadt->translate('fr')->setSettingsweiterePersonenberechtigteHelp('');

            $stadt->translate('de')->setSettingsEingabeDerGeschwisterHelp('');
            $stadt->translate('en')->setSettingsEingabeDerGeschwisterHelp('');
            $stadt->translate('fr')->setSettingsEingabeDerGeschwisterHelp('');

            $stadt->translate('de')->setSettingsEingabeDerGeschwisterHelpUpload('');
            $stadt->translate('en')->setSettingsEingabeDerGeschwisterHelpUpload('');
            $stadt->translate('fr')->setSettingsEingabeDerGeschwisterHelpUpload('');

            $stadt->translate('de')->setSchulindbetreuungPreiseFreitext('');
            $stadt->translate('en')->setSchulindbetreuungPreiseFreitext('');
            $stadt->translate('fr')->setSchulindbetreuungPreiseFreitext('');

            $stadt->translate('de')->setSettingsSkibPopupRegistrationText('');
            $stadt->translate('en')->setSettingsSkibPopupRegistrationText('');
            $stadt->translate('fr')->setSettingsSkibPopupRegistrationText('');

            $stadt->translate('de')->setPdftemplateGebuehrenbescheid('');
            $stadt->translate('en')->setPdftemplateGebuehrenbescheid('');
            $stadt->translate('fr')->setPdftemplateGebuehrenbescheid('');

            $stadt->translate('de')->setPdftemplateGebuehrenbescheidFerien('');
            $stadt->translate('en')->setPdftemplateGebuehrenbescheidFerien('');
            $stadt->translate('fr')->setPdftemplateGebuehrenbescheidFerien('');

            foreach ($stadt->getNewTranslations() as $newTranslation) {
                if (!$stadt->getTranslations()->contains($newTranslation) && !$stadt->getNewTranslations()->isEmpty()) {
                    $stadt->addTranslation($newTranslation);
                    $stadt->getNewTranslations()->removeElement($newTranslation);
                }
            }
        }

        $builder
            ->add('name', TextType::class, ['label' => 'Name der Stadt', 'translation_domain' => 'form'])
            ->add('slug', TextType::class, ['label' => 'Slug der Stadt', 'translation_domain' => 'form'])
            ->add('active',
                CheckboxType::class,
                ['required' => false, 'label' => 'Stadt aktiv', 'translation_domain' => 'form']
            )
            ->add('onlineCheckinEnable',
                CheckboxType::class,
                ['required' => false, 'label' => 'Online Checkin aktivieren', 'translation_domain' => 'form']
            )
            ->add('settingEncryptEmailAttachment',
                CheckboxType::class,
                ['required' => false, 'label' => 'Alle E-Mail-Anhänge sollen verschlüsselt werden', 'translation_domain' => 'form']
            )
            ->add('ferienprogramm',
                CheckboxType::class,
                ['required' => false, 'label' => 'Wir bieten eine Ferienbetreuung über dieses Portal an', 'translation_domain' => 'form']
            )
            ->add('schulkindBetreung',
                CheckboxType::class,
                ['required' => false, 'label' => 'Wir bieten eine Schulkindbetreuung über dieses Portal an', 'translation_domain' => 'form']
            )
            ->add('parentSickReportsEnabled',
                CheckboxType::class,
                ['required' => false, 'label' => 'Eltern-Krankmeldungen aktivieren', 'translation_domain' => 'form']
            )
            ->add('email', TextType::class, ['label' => 'Email', 'translation_domain' => 'form'])
            ->add('adresse', TextType::class, ['label' => 'Straße', 'translation_domain' => 'form'])
            ->add('adresszusatz',
                TextType::class,
                ['required' => false, 'label' => 'Adresszusatz', 'translation_domain' => 'form']
            )
            ->add('plz', TextType::class, ['label' => 'PLZ', 'translation_domain' => 'form'])
            ->add('ort', TextType::class, ['label' => 'Stadt', 'translation_domain' => 'form'])
            ->add('telefon', TextType::class, ['label' => 'Telefonnummer', 'translation_domain' => 'form'])
            ->add('ansprechpartner', TextType::class, ['label' => 'Ansprechpartner', 'translation_domain' => 'form'])
            ->add('stadtHomepage',
                TextType::class,
                ['required' => false, 'label' => 'Homepage URL', 'translation_domain' => 'form']
            )
            ->add('minBlocksPerDay',
                NumberType::class,
                ['required' => true, 'label' => 'Mindestanzahl an Blöcken pro Tag', 'translation_domain' => 'form']
            )
            ->add('minDaysperWeek',
                NumberType::class,
                ['required' => true, 'label' => 'Mindestanzahl an Blöcken pro Woche', 'translation_domain' => 'form']
            )
            ->add('preiskategorien',
                NumberType::class,
                ['required' => true, 'label' => 'Anzahl der Preiskategorien', 'translation_domain' => 'form']
            )
            ->add('secCodeAlwaysNew',
                CheckboxType::class,
                ['required' => false, 'label' => 'Der Security-Code soll bei jeder Änderung geändert werden', 'translation_domain' => 'form']
            )

            //SKIB Stammdaten einstallungen
            ->add('settingsAnzahlKindergeldempfanger',
                CheckboxType::class,
                ['required' => false, 'label' => 'Abfrage Anzahl Kindergeldberechtigter Kinder im Haushalt', 'translation_domain' => 'form']
            )
            ->add('settingsAnzahlKindergeldempfangerRequired',
                CheckboxType::class,
                ['required' => false, 'label' => 'Diese Angabe ist Mandatory?', 'translation_domain' => 'form']
            )
            ->add('settingsSozielHilfeEmpfanger',
                CheckboxType::class,
                ['required' => false, 'label' => 'Abfrage Beziehen Sie Leistungen nach dem SGB II, SGB XII, AsylbLG, Wohngeld oder Jugendhilfe?', 'translation_domain' => 'form']
            )
            ->add('settingsSozielHilfeEmpfangerRequired',
                CheckboxType::class,
                ['required' => false, 'label' => 'Diese Angabe ist Mandatory?', 'translation_domain' => 'form']
            )
            ->add('settingsFamilienpass',
                CheckboxType::class,
                ['required' => false, 'label' => 'Familienpass abfragen (20 % Ermäßigung auf die Schulkindbetreuung)', 'translation_domain' => 'form']
            )
            ->add('settingGehaltsklassen',
                CheckboxType::class,
                ['required' => false, 'label' => 'Gehaltsklassen abfragen?', 'translation_domain' => 'form']
            )
            ->add('settingGehaltsklassenRequired',
                CheckboxType::class,
                ['required' => false, 'label' => 'Diese Angabe ist Mandatory?', 'translation_domain' => 'form']
            )
            ->add('settingKinderimKiga',
                CheckboxType::class,
                ['required' => false, 'label' => 'Abfrage ob weiteres Kind im KiGa?', 'translation_domain' => 'form']
            )
            ->add('settingsweiterePersonenberechtigte',
                CheckboxType::class,
                ['required' => false, 'label' => 'Weitere Personenberechtigte hinzufügen.', 'translation_domain' => 'form']
            )
            ->add('settingsEingabeDerGeschwister',
                CheckboxType::class,
                ['required' => false, 'label' => 'Die Geschwisterkinder müssen aufgelistet werden.', 'translation_domain' => 'form']
            )
            ->add('settings_skib_disableIcs',
                CheckboxType::class,
                ['required' => false, 'label' => 'Es sollen KEINE Kalenderdatei an die Eltern versandt werden', 'translation_domain' => 'form']
            )
            ->add('noSecCodeForChangeChilds',
                CheckboxType::class,
                ['required' => false, 'label' => 'Die Mitarbeitenden benötigen keinen Security-Code für die Änderung', 'translation_domain' => 'form']
            )
            ->add('settingsSkibChangeDocumentChangeDateShow',
                CheckboxType::class,
                ['required' => false, 'label' => 'In dem Änderungsformular soll ein Änderungsdatum angezeigt werden', 'translation_domain' => 'form']
            )
            ->add('settingsSkibShowSetStartDateOnChange',
                CheckboxType::class,
                ['required' => false, 'label' => 'Zeige das Startdatum für die Änderung beim bearbeiten eines Kindes an,', 'translation_domain' => 'form']
            )
            ->add('settingSkibDefaultNextChange',
                TextType::class,
                ['required' => false, 'label' => 'Startdatum einer Änderung vom aktuellen Zeitpunkt in php-Schreibweise (first day of next month)', 'translation_domain' => 'form']
            )
            ->add('hideChildQuestions',
                CheckboxType::class,
                ['required' => false, 'label' => 'Verstecke die detaillierten Fragen bei der Kinderanmeldung', 'translation_domain' => 'form']
            )
            ->add('settingsSkibShowPopupOnRegistration',
                CheckboxType::class,
                ['required' => false, 'label' => 'Zeige ein Popupfenster beim Abschluss der RRegistrierung durch die Eltern', 'translation_domain' => 'form']
            )
            ->add('settingsSkibShowSonnencremeKinder',
                CheckboxType::class,
                ['required' => false, 'label' => 'Verstecke die Frage bei den Kindern an, ob Betreuer bei den Kindern Zecken entfernen dürfen', 'translation_domain' => 'form']
            )
            ->add('settingsSkibShowZeckenKinder',
                CheckboxType::class,
                ['required' => false, 'label' => 'Verstecke die Frage bei den Kindern an, ob Betreuer die Kinder mit Sonnencreme eincremen dürfen', 'translation_domain' => 'form']
            )
            ->add('settingsSkibShowPflasterKinder',
                CheckboxType::class,
                ['required' => false, 'label' => 'Zeige die Frage bei den Kindern, ob Erzieher bei den Kindern Pflaster anbringen dürfen', 'translation_domain' => 'form']
            )
            ->add('skipSettingShowChronicalDeseas',
                CheckboxType::class,
                ['required' => false, 'label' => 'Frage bei Kindern Chronische-Erkrankungen ab', 'translation_domain' => 'form']
            )
            ->add('settings_skib_sepaElektronisch',
                CheckboxType::class,
                ['required' => false, 'label' => 'Das SEPA Lastschriftmandat kann elektronisch erteilt werden', 'translation_domain' => 'form']
            )
            ->add('skibSettingsBypassBankdaten',
                CheckboxType::class,
                ['required' => false, 'label' => 'Es werden keine Bankdaten abgefragt', 'translation_domain' => 'form']
            )
            ->add('skibSettingsFinishButtonText',
                TextType::class,
                ['required' => false, 'label' => 'Text welcher auf dem Button zum abschließen der Anmeldung steht', 'translation_domain' => 'form']
            )
            ->add('settingsSkibSendGebuehrenbescheid',
                CheckboxType::class,
                ['required' => false, 'label' => 'Nach Abschluss der Anmeldung Gebührenbescheid per E-Mail an Eltern senden', 'translation_domain' => 'form']
            )
            ->add('settingsFerienSendGebuehrenbescheid',
                CheckboxType::class,
                ['required' => false, 'label' => 'Nach Buchung des Ferienprogramms Gebührenbescheid per E-Mail an Eltern senden', 'translation_domain' => 'form']
            )
            ->add('settingsDokumentUploadEnable',
                CheckboxType::class,
                ['required' => false, 'label' => 'Die Eltern können bei der Anmeldung zusätzliche Dokumente hochladen', 'translation_domain' => 'form']
            )
            ->add('settingsDokumentUploadTitle',
                TextType::class,
                ['required' => false, 'label' => 'Text welcher als Überschrift über dem Dokumenten-Upload Feld bei der Anmeldung steht', 'translation_domain' => 'form']
            )
            ->add('settingsDokumentUploadText',
                TextType::class,
                ['required' => false, 'label' => 'Text welcher in dem Dokumenten-Upload Feld bei der Anmeldung steht', 'translation_domain' => 'form']
            )
            ->add('settingsDokumentTemplates', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Unausgefüllte Formulare, zum Download und ausgefüllten Upload für den Nutzer',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])
            ->add('settingsFeatureLateRegistrationFinishMail',
                CheckboxType::class,
                ['required' => false, 'label' => 'Feature: Nachmeldungs-Mail', 'translation_domain' => 'form']
            )
            ->add('settingsFeatureLiveScoring',
                CheckboxType::class,
                ['required' => false, 'label' => 'Feature: Live Scoring', 'translation_domain' => 'form']
            )
            ->add('settingsFeatureChildMerge',
                CheckboxType::class,
                ['required' => false, 'label' => 'Feature: Stammdaten Merge', 'translation_domain' => 'form']
            )
            ->add('settingsFeatureInfomaExport',
                CheckboxType::class,
                ['required' => false, 'label' => 'Feature: Infoma Export', 'translation_domain' => 'form']
            )
            ->add('settingsFeatureFinanzplusExport',
                CheckboxType::class,
                ['required' => false, 'label' => 'Feature: Finanzplus Export', 'translation_domain' => 'form']
            )
            ->add('settingsAlternativeRegistrationForm',
                CheckboxType::class,
                ['required' => false, 'label' => 'Eigenes Anmeldungs-/Änderungsformular nutzen', 'translation_domain' => 'form']
            )
            ->add('settingsAlternativeRegistrationFormUrl',
                UrlType::class,
                ['default_protocol' => 'https', 'required' => false, 'label' => 'Link zu eigenem Anmeldungs-/Änderungsformular', 'translation_domain' => 'form']
            )
            ->add('emailDokumente_confirm', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Dokumente für die E-Mail-Bestätigungsmail',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])
            ->add('emailDokumente_schulkindbetreuung_anmeldung', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Dokumente für die Anmeldemail',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])
            ->add('emailDokumente_schulkindbetreuung_anderung', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Dokumente für die Änderungsmail',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])
            ->add('emailDokumente_schulkindbetreuung_buchung', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Dokumente für die Buchungsmail',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])
            ->add('emailDokumente_schulkindbetreuung_abmeldung', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Dokumente für die Abmeldungsmail',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])

            //SKIB Stammdateneinstallungen
            ->add('emailDokumente_rechnung', EntityType::class, [
                // looks for choices from this entity
                'class' => File::class,
                'label' => 'Dokumente für die Rechnungsmail',
                // uses the User.username property as the visible option string
                'choice_label' => 'originalName',
                'choices' => $stadt->getUploads(),
                // used to render a select box, check boxes or radios
                'multiple' => true,
                'expanded' => true,
                'required' => false
            ])
            ->add('allowCreateInvoiceInFuture',
                CheckboxType::class,
                ['required' => false, 'label' => 'Erlaube das erstellen Rechnungen in der Zukunft (Zum Debugging)', 'translation_domain' => 'form']
            )
            ->add('showShowMoreToggleOnHomescreen',
                CheckboxType::class,
                ['required' => false, 'label' => 'Zeige den "Mehr lesen" Button auf der Startseite an', 'translation_domain' => 'form']
            )
            ->add('gehaltsklassen', CollectionType::class, [
                'entry_type' => TextType::class,
                'entry_options' => ['label' => 'Bezeichnung der Gehaltsklassen', 'translation_domain' => 'form']
            ])
            ->add('imageFile', VichImageType::class, [
                'required' => false,
                'allow_delete' => true,
                'delete_label' => 'Löschen',
                'label' => 'Hintergrundbild hochladen',
                'translation_domain' => 'form'
            ])
            ->add('logoStadtFile', VichImageType::class, [
                'required' => false,
                'allow_delete' => true,
                'delete_label' => 'Löschen',
                'label' => 'Logo hochladen',
                'translation_domain' => 'form'
            ])
            ->add('logoUrl',
                TextType::class,
                ['required' => false, 'label' => 'URL für Logo', 'translation_domain' => 'form']
            )
            ->add('hauptfarbe',
                TextType::class,
                ['required' => false, 'label' => 'Hauptfarbe(HTML Code)', 'translation_domain' => 'form']
            )
            ->add('akzentfarbe',
                TextType::class,
                ['required' => false, 'label' => 'Akzentfarbe (HTML Code)', 'translation_domain' => 'form']
            )
            ->add('akzentfarbeFehler',
                TextType::class,
                ['required' => false, 'label' => 'Akzentfarbe Fehler (HTML Code)', 'translation_domain' => 'form']
            )
            ->add('customCss',
                TextareaType::class,
                ['attr' => ['rows' => 10], 'required' => false, 'label' => 'Individuelles CSS', 'translation_domain' => 'form', 'help' => 'Dieses CSS wird auf allen Frontend-Seiten dieser Stadt im Header ausgegeben.']
            )
            ->add('translations', TranslationsType::class, [

                    'fields' => [
                        'datenschutz' => [

                            'attr' => ['rows' => 6, 'class' => 'onlineEditor'],
                            'label' => 'Datenschutz',
                            'translation_domain' => 'form'
                        ],
                        'infoText' => [

                            'attr' => ['rows' => 6, 'class' => 'onlineEditor'],
                            'label' => 'Infotext',
                            'translation_domain' => 'form'
                        ],
                        'agb' => [

                            'attr' => ['rows' => 6, 'class' => 'onlineEditor'],
                            'label' => 'Allgemeine Vertragsbedingungen',
                            'translation_domain' => 'form'
                        ],
                        'catererInfo' => [

                            'attr' => ['rows' => 6,],
                            'label' => 'Information zum Caterer',
                            'translation_domain' => 'form'
                        ],
                        'careBlockInfo' => [

                            'attr' => ['rows' => 6,],
                            'label' => 'Information zum Caterer',
                            'translation_domain' => 'form'
                        ],
                        'coverText' => [

                            'attr' => ['rows' => 6, 'class' => 'onlineEditor'],
                            'label' => 'Text in der "Wichtig" Box auf der Startseite',
                            'translation_domain' => 'form'
                        ],

                        'settingKinderimKigaHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'settingGehaltsklassenHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'settingsSozielHilfeEmpfangerHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'settingsAnzahlKindergeldempfangerHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'settingsEingabeDerGeschwisterHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'settingsEingabeDerGeschwisterHelpUpload' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Hilfetext für den Upload von Dateien. Als verifikation für den Erhalt von Kindergeld. Leerlassen wenn es keinen Upload geben soll.)',
                            'translation_domain' => 'form'
                        ],
                        'settingsweiterePersonenberechtigteHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'settingsChronicalDesesHelp' => [

                            'attr' => ['rows' => 3,],
                            'label' => 'Hilfetext (Text in den Fragezeigen)',
                            'translation_domain' => 'form'
                        ],
                        'schulindbetreuungPreiseFreitext' => [
                            'attr' => ['rows' => 3, 'class' => 'onlineEditor'],
                            'label' => 'Freitext, welcher bei der Informationen->Preise unter der Preistabelle angezeigt werden soll ',
                            'translation_domain' => 'form'
                        ],
                        'schulkindbetreuungBlockDeaktiviertText' => [
                            'attr' => ['rows' => 1, 'class' => 'onlineEditor'],
                            'label' => 'Welche Nachricht soll Eltern angezeigt werden, wenn ein Zeitblock deaktiviert worden ist',
                            'translation_domain' => 'form'
                        ],
                        'settings_skib_shoolyear_naming' => [
                            'attr' => ['rows' => 1],
                            'label' => 'Bezeichnung der Schuljahre (JSON-Array)',
                            'translation_domain' => 'form'
                        ],
                        'settingsSkibTextWhenClosed' => [
                            'attr' => ['rows' => 3, 'class' => 'onlineEditor'],
                            'label' => 'Text, welcher den Eltern angezeigt wird, wenn die Anmeldung geschlossen ist',
                            'translation_domain' => 'form'
                        ],
                        'popUpTextVorBezahlung' => [
                            'attr' => ['rows' => 3, 'class' => 'onlineEditor'],
                            'label' => 'Text, welcher den Eltern angezeigt wird, bevor diese Ihre Bankdaten eingeben können. Diese Meldung muss quitiert werden bevor sie weitergeleitet werden',
                            'translation_domain' => 'form'
                        ],
                        'settingsSkibPopupRegistrationText' => [
                            'attr' => ['rows' => 3, 'class' => 'onlineEditor'],
                            'label' => 'Text des Popups, welches den Eltern vor Abschluss der Registrierung angezeigt wird.',
                            'translation_domain' => 'form'
                        ],
                        'settingsExtraTextEmailAnmeldungMitBeworben' => [
                            'attr' => ['rows' => 3, 'class' => 'onlineEditor'],
                            'label' => 'Text welcher in der E-Mail für eine Anmeldung mit beworbenen Zeitblöcken zusätzlich angezeigt wird. (Markdown)',
                            'translation_domain' => 'form'
                        ],
                        'settingsExtraTextEmailAnmeldung' => [
                            'attr' => ['rows' => 3, 'class' => 'onlineEditor'],
                            'label' => 'Text welcher in der E-Mail für eine Anmeldung ohne beworbenen Zeitblöcken zusätzlich angezeigt wird. (Markdown)',
                            'translation_domain' => 'form'
                        ],
                        'emailtemplateAnmeldung' => [
                            'attr' => ['rows' => 5, 'class' => 'codeEditor'],
                            'label' => 'TWIG Template für Anmelde-Email',
                            'translation_domain' => 'form'
                        ],
                        'emailtemplateBuchung' => [
                            'attr' => ['rows' => 5, 'class' => 'codeEditor'],
                            'label' => 'TWIG Template für Anmeldebestätigung-Email',
                            'translation_domain' => 'form'
                        ],
                        'emailtemplateAbmeldung' => [
                            'attr' => ['rows' => 5, 'class' => 'codeEditor'],
                            'label' => 'TWIG Template für E-Mail bei Abmeldung',
                            'translation_domain' => 'form'
                        ],
                        'emailtemplateStammdatenEdit' => [
                            'attr' => ['rows' => 5, 'class' => 'codeEditor'],
                            'label' => 'TWIG Template für Email nach Bearbeiten der Stammdaten',
                            'translation_domain' => 'form'
                        ],
                        'pdftemplateGebuehrenbescheid' => [
                            'attr' => ['rows' => 10, 'class' => 'codeEditor'],
                            'label' => 'TWIG Template für Gebührenbescheid-PDF',
                            'translation_domain' => 'form'
                        ],
                        'pdftemplateGebuehrenbescheidFerien' => [
                            'attr' => ['rows' => 10, 'class' => 'codeEditor'],
                            'label' => 'TWIG Template für Gebührenbescheid-PDF (Ferienprogramm)',
                            'translation_domain' => 'form'
                        ]
                    ]
                ]
            )
            ->add('imprint',
                TextareaType::class,
                ['attr' => ['rows' => 6, 'class' => 'onlineEditor'], 'required' => true, 'label' => 'Impressum der Stadt', 'translation_domain' => 'form']
            )
            ->add('skibSettingsAbmeldungEmailText',
                TextareaType::class,
                ['attr' => ['rows' => 6, 'class' => 'onlineEditor'], 'required' => true, 'label' => 'E-Mail welche an die Eltern geschickt werden wenn die Kinder nicht kopiert werden, da sie einer Abschlussklasse sind', 'translation_domain' => 'form']
            )
            ->add('autoAssign_formula',
                TextareaType::class,
                ['attr' => ['rows' => 6], 'required' => true, 'label' => 'Formel für die Gewichtsberechnung pro Kind']
            )
            ->add('submit', SubmitType::class, ['label' => 'Speichern', 'translation_domain' => 'form'])
        ;

    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Stadt::class,
            'gehaltsklasse' => 1,
        ]);
        $resolver->setAllowedTypes('gehaltsklasse', 'integer');
    }
}

