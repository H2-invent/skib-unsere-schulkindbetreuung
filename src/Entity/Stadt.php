<?php

namespace App\Entity;

use App\Repository\StadtRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Knp\DoctrineBehaviors\Contract\Entity\TranslatableInterface;
use Knp\DoctrineBehaviors\Model\Translatable\TranslatableTrait;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

/**
 * @Vich\Uploadable
 */
#[ORM\Entity(repositoryClass: StadtRepository::class)]
class Stadt implements TranslatableInterface
{
    use TranslatableTrait;

    public function __serialize(): array
    {
        return array('id' => $this->id);
    }

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[Assert\NotBlank]
    #[ORM\Column(type: 'string', length: 32, unique: true)]
    private $slug;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $Name;

    #[ORM\OneToMany(targetEntity: Anmeldefristen::class, mappedBy: 'stadt')]
    private $anmeldefristens;

    #[ORM\OneToMany(targetEntity: Organisation::class, mappedBy: 'stadt')]
    private $organisations;

    #[ORM\OneToMany(targetEntity: Schule::class, mappedBy: 'stadt')]
    private $schules;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'datetime')]
    private $created_at;

    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $image;

    /**
     * @Vich\UploadableField(mapping="profil_picture", fileNameProperty="image")
     * @var File
     */
    private $imageFile;
    /**
     * @var string
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $logoStadt;

    /**
     * @Vich\UploadableField(mapping="profil_picture", fileNameProperty="logoStadt")
     * @var File
     */
    private $logoStadtFile;
    /**
     * @var \DateTime
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private $updatedAt;

    #[ORM\Column(type: 'boolean')]
    private $deleted = false;

    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $email;

    #[ORM\Column(type: 'text', nullable: true)]
    private $smtpServer;

    #[ORM\Column(type: 'text', nullable: true)]
    private $smtpPort;

    #[ORM\Column(type: 'text', nullable: true)]
    private $smtpUsername;

    #[ORM\Column(type: 'text', nullable: true)]
    private $smtpPassword;

    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $telefon;

    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $adresse;

    #[ORM\Column(type: 'text', nullable: true)]
    private $adresszusatz;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $plz;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $ort;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank]
    #[ORM\Column(type: 'text')]
    private $ansprechpartner;

    #[ORM\Column(type: 'text', nullable: true)]
    private $hauptfarbe;

    #[ORM\Column(type: 'text', nullable: true)]
    private $akzentfarbe;

    #[ORM\Column(type: 'text', nullable: true)]
    private $akzentfarbeFehler;

    #[ORM\Column(type: 'text', nullable: true)]
    private $customCss;


    #[ORM\OneToMany(targetEntity: Active::class, mappedBy: 'stadt')]
    private $actives;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank]
    #[ORM\Column(type: 'integer')]
    private $preiskategorien;

    #[ORM\Column(type: 'text', nullable: true)]
    private $logoUrl;

    #[ORM\Column(type: 'text', nullable: true)]
    private $stadtHomepage;

    #[ORM\OneToMany(targetEntity: News::class, mappedBy: 'stadt')]
    private $news;

    #[ORM\Column(type: 'text', nullable: true)]
    private $berechnungsFormel = '
      
        $kinder = $adresse->getKinds()->toArray();
        usort(
            $kinder,
            function ($a, $b) {
                if ($a->getGeburtstag() == $b->getGeburtstag()) {
                    return 0;
                }

                return ($a->getGeburtstag() < $b->getGeburtstag()) ? -1 : 1;
            }
        );
        
        $summe += $this->getBetragforKindBetreuung($kind, $adresse);
       ';

    #[ORM\Column(type: 'boolean')]
    private $ferienprogramm;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $schulkindBetreung;


    #[ORM\OneToMany(targetEntity: Ferienblock::class, mappedBy: 'stadt')]
    private $ferienblocks;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'json')]
    private $gehaltsklassen = [];

    #[ORM\Column(type: 'text', nullable: true)]
    private $imprint;

    #[ORM\Column(type: 'boolean')]
    private $active;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'integer')]
    private $minDaysperWeek = 1;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'integer')]
    private $minBlocksPerDay = 0;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $onlineCheckinEnable;

    #[ORM\Column(type: 'boolean')]
    private $secCodeAlwaysNew;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $showShowMoreToggleOnHomescreen;

    #[ORM\Column(type: 'boolean')]
    private $settingsAnzahlKindergeldempfanger = false;

    #[ORM\Column(type: 'boolean')]
    private $settingsSozielHilfeEmpfanger = false;

    #[ORM\Column(type: 'boolean')]
    private $settingsAnzahlKindergeldempfangerRequired = false;

    #[ORM\Column(type: 'boolean')]
    private $settingsSozielHilfeEmpfangerRequired = false;


    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingKinderimKiga = false;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingGehaltsklassen = false;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingGehaltsklassenRequired = false;

    #[ORM\OneToMany(targetEntity: \App\Entity\File::class, mappedBy: 'stadt')]
    private $uploads;

    #[ORM\JoinTable(name: 'dokumente_confirm')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $emailDokumente_confirm;

    #[ORM\JoinTable(name: 'dokumete_skib_anmeldung')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $emailDokumente_schulkindbetreuung_anmeldung;

    #[ORM\JoinTable(name: 'dokumete_skib_buchung')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $emailDokumente_schulkindbetreuung_buchung;

    #[ORM\JoinTable(name: 'dokumete_skib_anderung')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $emailDokumente_schulkindbetreuung_anderung;

    #[ORM\JoinTable(name: 'dokumete_rechnung')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $emailDokumente_rechnung;

    #[ORM\JoinTable(name: 'dokumete_skib_abmeldung')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $emailDokumente_schulkindbetreuung_abmeldung;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingsEingabeDerGeschwister = false;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingsweiterePersonenberechtigte = false;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settings_skib_sepaElektronisch;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingEncryptEmailAttachment;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settings_skib_disableIcs;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settings_skib_change_document_change_date_show;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $NoSecCodeForChangeChilds;

    #[ORM\Column(type: 'text', nullable: true)]
    private $settingSkibDefaultNextChange;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $settingsSkibShowSetStartDateOnChange;

    #[ORM\Column(type: 'text', nullable: true)]
    private $skibSettingsAbmeldungEmailText;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private $skibSettingsBypassBankdaten;

    #[ORM\Column(type: 'text', nullable: true)]
    private $skibSettingsFinishButtonText;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $settingsSkibSendGebuehrenbescheid = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $settingsFerienSendGebuehrenbescheid = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $settingsFamilienpass = false;

    #[ORM\Column(nullable: true)]
    private ?bool $hideChildQuestions = null;

    #[ORM\Column(nullable: true)]
    private ?bool $settingsSkibShowPopupOnRegistration = null;

    #[ORM\Column(nullable: true)]
    private ?bool $settingsSkibShowSonnencremeKinder = null;

    #[ORM\Column(nullable: true)]
    private ?bool $settingsSkibShowZeckenKinder = null;

    #[ORM\Column(length: 1024, nullable: true)]
    private ?string $settingsDokumentUploadText = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $autoAssign_formula = null;

    #[ORM\Column(nullable: true)]
    private ?bool $settingsSkibShowPflasterKinder = null;


    #[ORM\Column(length: 255, nullable: true)]
    private ?string $settingsDokumentUploadTitle = null;

    #[ORM\JoinTable(name: 'dokumente_upload_templates')]
    #[ORM\ManyToMany(targetEntity: \App\Entity\File::class)]
    private $settingsDokumentTemplates;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsDokumentUploadEnable = null;

    #[ORM\Column(nullable: true)]
    private ?bool $allowCreateInvoiceInFuture = null;

    #[ORM\Column(nullable: true)]
    private ?bool $skip_setting_show_chronicalDeseas = null;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $parentSickReportsEnabled = false;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsFeatureLateRegistrationFinishMail = false;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsFeatureLiveScoring = false;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsFeatureChildMerge = false;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsAlternativeRegistrationForm = false;

    #[ORM\Column(length: 1027, nullable: true)]
    private ?string $settingsAlternativeRegistrationFormUrl = null;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsFeatureInfomaExport = false;

    #[ORM\Column(options: ['default' => false])]
    private ?bool $settingsFeatureFinanzplusExport = false;


    public function __construct()
    {
        $this->anmeldefristens = new ArrayCollection();
        $this->organisations = new ArrayCollection();
        $this->schules = new ArrayCollection();
        $this->actives = new ArrayCollection();
        $this->news = new ArrayCollection();
        $this->ferienblocks = new ArrayCollection();
        $this->uploads = new ArrayCollection();
        $this->emailDokumente_confirm = new ArrayCollection();
        $this->emailDokumente_schulkindbetreuung_anmeldung = new ArrayCollection();
        $this->emailDokumente_schulkindbetreuung_buchung = new ArrayCollection();
        $this->emailDokumente_schulkindbetreuung_anderung = new ArrayCollection();
        $this->emailDokumente_rechnung = new ArrayCollection();
        $this->emailDokumente_schulkindbetreuung_abmeldung = new ArrayCollection();
        $this->settingsDokumentTemplates = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->Name;
    }

    public function setName(?string $Name): self
    {
        $this->Name = $Name;

        return $this;
    }

    /**
     * @return Collection|Anmeldefristen[]
     */
    public function getAnmeldefristens(): Collection
    {
        return $this->anmeldefristens;
    }

    public function addAnmeldefristen(Anmeldefristen $anmeldefristen): self
    {
        if (!$this->anmeldefristens->contains($anmeldefristen)) {
            $this->anmeldefristens[] = $anmeldefristen;
            $anmeldefristen->setStadt($this);
        }

        return $this;
    }

    public function removeAnmeldefristen(Anmeldefristen $anmeldefristen): self
    {
        if ($this->anmeldefristens->contains($anmeldefristen)) {
            $this->anmeldefristens->removeElement($anmeldefristen);
            // set the owning side to null (unless already changed)
            if ($anmeldefristen->getStadt() === $this) {
                $anmeldefristen->setStadt(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Organisation[]
     */
    public function getOrganisations(): ?Collection
    {
        return $this->organisations;
    }

    public function addOrganisation(Organisation $organisation): self
    {
        if (!$this->organisations->contains($organisation)) {
            $this->organisations[] = $organisation;
            $organisation->setStadt($this);
        }

        return $this;
    }

    public function removeOrganisation(Organisation $organisation): self
    {
        if ($this->organisations->contains($organisation)) {
            $this->organisations->removeElement($organisation);
            // set the owning side to null (unless already changed)
            if ($organisation->getStadt() === $this) {
                $organisation->setStadt(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Schule[]
     */
    public function getSchules(): Collection
    {
        return $this->schules;
    }

    public function addSchule(Schule $schule): self
    {
        if (!$this->schules->contains($schule)) {
            $this->schules[] = $schule;
            $schule->setStadt($this);
        }

        return $this;
    }

    public function removeSchule(Schule $schule): self
    {
        if ($this->schules->contains($schule)) {
            $this->schules->removeElement($schule);
            // set the owning side to null (unless already changed)
            if ($schule->getStadt() === $this) {
                $schule->setStadt(null);
            }
        }

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeInterface $created_at): self
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getDeleted(): ?bool
    {
        return $this->deleted;
    }

    public function setDeleted(bool $deleted): self
    {
        $this->deleted = $deleted;

        return $this;
    }

    public function setImageFile(File $image = null)
    {
        $this->imageFile = $image;

        // VERY IMPORTANT:
        // It is required that at least one field changes if you are using Doctrine,
        // otherwise the event listeners won't be called and the file is lost
        if ($image) {
            // if 'updatedAt' is not defined in your entity, use another property
            $this->updatedAt = new \DateTime('now');
        }
    }

    public function getImageFile()
    {
        return $this->imageFile;
    }

    public function setImage($image)
    {
        $this->image = $image;
    }

    public function getImage()
    {
        return $this->image;
    }

    public function setLogoStadtFile(File $logoStadtFile = null)
    {
        $this->logoStadtFile = $logoStadtFile;

        // VERY IMPORTANT:
        // It is required that at least one field changes if you are using Doctrine,
        // otherwise the event listeners won't be called and the file is lost
        if ($logoStadtFile) {
            // if 'updatedAt' is not defined in your entity, use another property
            $this->updatedAt = new \DateTime('now');
        }
    }

    public function getLogoStadtFile()
    {
        return $this->logoStadtFile;
    }

    public function setLogoStadt($logoStadt)
    {
        $this->logoStadt = $logoStadt;
    }

    public function getLogoStadt()
    {
        return $this->logoStadt;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getSmtpServer(): ?string
    {
        return $this->smtpServer;
    }

    public function setSmtpServer(?string $smtpServer): self
    {
        $this->smtpServer = $smtpServer;

        return $this;
    }

    public function getSmtpPort(): ?string
    {
        return $this->smtpPort;
    }

    public function setSmtpPort(?string $smtpPort): self
    {
        $this->smtpPort = $smtpPort;

        return $this;
    }

    public function getSmtpUsername(): ?string
    {
        return $this->smtpUsername;
    }

    public function setSmtpUsername(?string $smtpUsername): self
    {
        $this->smtpUsername = $smtpUsername;

        return $this;
    }

    public function getSmtpPassword(): ?string
    {
        return $this->smtpPassword;
    }

    public function setSmtpPassword(?string $smtpPassword): self
    {
        $this->smtpPassword = $smtpPassword;

        return $this;
    }

    public function getTelefon(): ?string
    {
        return $this->telefon;
    }

    public function setTelefon(?string $telefon): self
    {
        $this->telefon = $telefon;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): self
    {
        $this->adresse = $adresse;

        return $this;
    }

    public function getAdresszusatz(): ?string
    {
        return $this->adresszusatz;
    }

    public function setAdresszusatz(?string $adresszusatz): self
    {
        $this->adresszusatz = $adresszusatz;

        return $this;
    }

    public function getPlz(): ?string
    {
        return $this->plz;
    }

    public function setPlz(?string $plz): self
    {
        $this->plz = $plz;

        return $this;
    }

    public function getOrt(): ?string
    {
        return $this->ort;
    }

    public function setOrt(?string $ort): self
    {
        $this->ort = $ort;

        return $this;
    }

    public function getAnsprechpartner(): ?string
    {
        return $this->ansprechpartner;
    }

    public function setAnsprechpartner(?string $ansprechpartner): self
    {
        $this->ansprechpartner = $ansprechpartner;

        return $this;
    }

    public function getHauptfarbe(): ?string
    {
        return $this->hauptfarbe;
    }

    public function setHauptfarbe(?string $hauptfarbe): self
    {
        $this->hauptfarbe = $hauptfarbe;

        return $this;
    }

    public function getAkzentfarbe(): ?string
    {
        return $this->akzentfarbe;
    }

    public function setAkzentfarbe(?string $akzentfarbe): self
    {
        $this->akzentfarbe = $akzentfarbe;

        return $this;
    }

    public function getAkzentfarbeFehler(): ?string
    {
        return $this->akzentfarbeFehler;
    }

    public function setAkzentfarbeFehler(?string $akzentfarbeFehler): self
    {
        $this->akzentfarbeFehler = $akzentfarbeFehler;

        return $this;
    }


    /**
     * @return Collection|Active[]
     */
    public function getActives(): Collection
    {
        return $this->actives;
    }

    public function addActive(Active $active): self
    {
        if (!$this->actives->contains($active)) {
            $this->actives[] = $active;
            $active->setStadt($this);
        }

        return $this;
    }

    public function removeActive(Active $active): self
    {
        if ($this->actives->contains($active)) {
            $this->actives->removeElement($active);
            // set the owning side to null (unless already changed)
            if ($active->getStadt() === $this) {
                $active->setStadt(null);
            }
        }

        return $this;
    }

    public function getPreiskategorien(): ?int
    {
        return $this->preiskategorien;
    }

    public function setPreiskategorien(?int $preiskategorien): self
    {
        $this->preiskategorien = $preiskategorien;

        return $this;
    }

    public function getLogoUrl(): ?string
    {
        return $this->logoUrl;
    }

    public function setLogoUrl(?string $logoUrl): self
    {
        $this->logoUrl = $logoUrl;

        return $this;
    }

    public function getStadtHomepage(): ?string
    {
        return $this->stadtHomepage;
    }

    public function setStadtHomepage(?string $stadtHomepage): self
    {
        $this->stadtHomepage = $stadtHomepage;

        return $this;
    }

    /**
     * @return Collection|News[]
     */
    public function getNews(): Collection
    {
        return $this->news;
    }

    public function addNews(News $news): self
    {
        if (!$this->news->contains($news)) {
            $this->news[] = $news;
            $news->setStadt($this);
        }

        return $this;
    }

    public function removeNews(News $news): self
    {
        if ($this->news->contains($news)) {
            $this->news->removeElement($news);
            // set the owning side to null (unless already changed)
            if ($news->getStadt() === $this) {
                $news->setStadt(null);
            }
        }

        return $this;
    }

    public function getBerechnungsFormel(): ?string
    {
        return $this->berechnungsFormel;
    }

    public function setBerechnungsFormel(?string $berechnungsFormel): self
    {
        $this->berechnungsFormel = $berechnungsFormel;

        return $this;
    }

    public function getFerienprogramm(): ?bool
    {
        return $this->ferienprogramm;
    }

    public function setFerienprogramm(bool $ferienprogramm): self
    {
        $this->ferienprogramm = $ferienprogramm;

        return $this;
    }

    public function getSchulkindBetreung(): ?bool
    {
        return $this->schulkindBetreung;
    }

    public function setSchulkindBetreung(bool $schulkindBetreung): self
    {
        $this->schulkindBetreung = $schulkindBetreung;

        return $this;
    }


    /**
     * @return Collection|Ferienblock[]
     */
    public function getFerienblocks(): Collection
    {
        return $this->ferienblocks;
    }

    public function addFerienblock(Ferienblock $ferienblock): self
    {
        if (!$this->ferienblocks->contains($ferienblock)) {
            $this->ferienblocks[] = $ferienblock;
            $ferienblock->setStadt($this);
        }

        return $this;
    }

    public function removeFerienblock(Ferienblock $ferienblock): self
    {
        if ($this->ferienblocks->contains($ferienblock)) {
            $this->ferienblocks->removeElement($ferienblock);
            // set the owning side to null (unless already changed)
            if ($ferienblock->getStadt() === $this) {
                $ferienblock->setStadt(null);
            }
        }

        return $this;
    }

    public function getGehaltsklassen(): ?array
    {
        return $this->gehaltsklassen;
    }

    public function setGehaltsklassen(array $gehaltsklassen): self
    {
        $this->gehaltsklassen = $gehaltsklassen;

        return $this;
    }

    public function getImprint(): ?string
    {
        return $this->imprint;
    }

    public function setImprint(?string $imprint): self
    {
        $this->imprint = $imprint;

        return $this;
    }

    public function getActive(): ?bool
    {
        return $this->active;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    public function getMinDaysperWeek(): ?int
    {
        return $this->minDaysperWeek;
    }

    public function setMinDaysperWeek(int $minDaysperWeek): self
    {
        $this->minDaysperWeek = $minDaysperWeek;

        return $this;
    }

    public function getMinBlocksPerDay(): ?int
    {
        return $this->minBlocksPerDay;
    }

    public function setMinBlocksPerDay(int $minBlocksPerDay): self
    {
        $this->minBlocksPerDay = $minBlocksPerDay;

        return $this;
    }

    public function getOnlineCheckinEnable(): ?bool
    {
        return $this->onlineCheckinEnable;
    }

    public function setOnlineCheckinEnable(?bool $onlineCheckinEnable): self
    {
        $this->onlineCheckinEnable = $onlineCheckinEnable;

        return $this;
    }

    public function getSecCodeAlwaysNew(): ?bool
    {
        return $this->secCodeAlwaysNew;
    }

    public function setSecCodeAlwaysNew(bool $secCodeAlwaysNew): self
    {
        $this->secCodeAlwaysNew = $secCodeAlwaysNew;

        return $this;
    }

    public function getShowShowMoreToggleOnHomescreen(): ?bool
    {
        return $this->showShowMoreToggleOnHomescreen;
    }

    public function setShowShowMoreToggleOnHomescreen(?bool $showShowMoreToggleOnHomescreen): self
    {
        $this->showShowMoreToggleOnHomescreen = $showShowMoreToggleOnHomescreen;

        return $this;
    }

    public function getSettingsAnzahlKindergeldempfanger(): ?bool
    {
        return $this->settingsAnzahlKindergeldempfanger;
    }

    public function setSettingsAnzahlKindergeldempfanger(bool $settingsAnzahlKindergeldempfanger): self
    {
        $this->settingsAnzahlKindergeldempfanger = $settingsAnzahlKindergeldempfanger;

        return $this;
    }

    public function getSettingsSozielHilfeEmpfanger(): ?bool
    {
        return $this->settingsSozielHilfeEmpfanger;
    }

    public function setSettingsSozielHilfeEmpfanger(bool $settingsSozielHilfeEmpfanger): self
    {
        $this->settingsSozielHilfeEmpfanger = $settingsSozielHilfeEmpfanger;

        return $this;
    }

    public function getSettingsAnzahlKindergeldempfangerRequired(): ?bool
    {
        return $this->settingsAnzahlKindergeldempfangerRequired;
    }

    public function setSettingsAnzahlKindergeldempfangerRequired(bool $settingsAnzahlKindergeldempfangerRequired): self
    {
        $this->settingsAnzahlKindergeldempfangerRequired = $settingsAnzahlKindergeldempfangerRequired;

        return $this;
    }

    public function getSettingsSozielHilfeEmpfangerRequired(): ?bool
    {
        return $this->settingsSozielHilfeEmpfangerRequired;
    }

    public function setSettingsSozielHilfeEmpfangerRequired(bool $settingsSozielHilfeEmpfangerRequired): self
    {
        $this->settingsSozielHilfeEmpfangerRequired = $settingsSozielHilfeEmpfangerRequired;

        return $this;
    }

    public function getSettingsAnzahlKindergeldempfangerHelp(): ?string
    {
        return $this->settingsAnzahlKindergeldempfangerHelp;
    }

    public function setSettingsAnzahlKindergeldempfangerHelp(?string $settingsAnzahlKindergeldempfangerHelp): self
    {
        $this->settingsAnzahlKindergeldempfangerHelp = $settingsAnzahlKindergeldempfangerHelp;

        return $this;
    }

    public function getSettingsSozielHilfeEmpfangerHelp(): ?string
    {
        return $this->settingsSozielHilfeEmpfangerHelp;
    }

    public function setSettingsSozielHilfeEmpfangerHelp(?string $settingsSozielHilfeEmpfangerHelp): self
    {
        $this->settingsSozielHilfeEmpfangerHelp = $settingsSozielHilfeEmpfangerHelp;

        return $this;
    }

    public function getSettingKinderimKiga(): ?bool
    {
        return $this->settingKinderimKiga;
    }

    public function setSettingKinderimKiga(?bool $settingKinderimKiga): self
    {
        $this->settingKinderimKiga = $settingKinderimKiga;

        return $this;
    }

    public function getSettingKinderimKigaHelp(): ?string
    {
        return $this->settingKinderimKigaHelp;
    }

    public function setSettingKinderimKigaHelp(?string $settingKinderimKigaHelp): self
    {
        $this->settingKinderimKigaHelp = $settingKinderimKigaHelp;

        return $this;
    }

    public function getSettingGehaltsklassen(): ?bool
    {
        return $this->settingGehaltsklassen;
    }

    public function setSettingGehaltsklassen(?bool $settingGehaltsklassen): self
    {
        $this->settingGehaltsklassen = $settingGehaltsklassen;

        return $this;
    }

    public function getSettingGehaltsklassenRequired(): ?bool
    {
        return $this->settingGehaltsklassenRequired;
    }

    public function setSettingGehaltsklassenRequired(?bool $settingGehaltsklassenRequired): self
    {
        $this->settingGehaltsklassenRequired = $settingGehaltsklassenRequired;

        return $this;
    }

    public function getSettingGehaltsklassenHelp(): ?string
    {
        return $this->settingGehaltsklassenHelp;
    }

    public function setSettingGehaltsklassenHelp(?string $settingGehaltsklassenHelp): self
    {
        $this->settingGehaltsklassenHelp = $settingGehaltsklassenHelp;

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getUploads(): Collection
    {
        return $this->uploads;
    }

    public function addUpload(\App\Entity\File $upload): self
    {
        if (!$this->uploads->contains($upload)) {
            $this->uploads[] = $upload;
            $upload->setStadt($this);
        }

        return $this;
    }

    public function removeUpload(\App\Entity\File $upload): self
    {
        if ($this->uploads->removeElement($upload)) {
            // set the owning side to null (unless already changed)
            if ($upload->getStadt() === $this) {
                $upload->setStadt(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getEmailDokumenteConfirm(): Collection
    {
        return $this->emailDokumente_confirm;
    }

    public function addEmailDokumenteConfirm(\App\Entity\File $emailDokumenteConfirm): self
    {
        if (!$this->emailDokumente_confirm->contains($emailDokumenteConfirm)) {
            $this->emailDokumente_confirm[] = $emailDokumenteConfirm;
        }

        return $this;
    }

    public function removeEmailDokumenteConfirm(\App\Entity\File $emailDokumenteConfirm): self
    {
        $this->emailDokumente_confirm->removeElement($emailDokumenteConfirm);

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getEmailDokumenteSchulkindbetreuungAnmeldung(): Collection
    {
        return $this->emailDokumente_schulkindbetreuung_anmeldung;
    }

    public function addEmailDokumenteSchulkindbetreuungAnmeldung(\App\Entity\File $emailDokumenteSchulkindbetreuungAnmeldung): self
    {
        if (!$this->emailDokumente_schulkindbetreuung_anmeldung->contains($emailDokumenteSchulkindbetreuungAnmeldung)) {
            $this->emailDokumente_schulkindbetreuung_anmeldung[] = $emailDokumenteSchulkindbetreuungAnmeldung;
        }

        return $this;
    }

    public function removeEmailDokumenteSchulkindbetreuungAnmeldung(\App\Entity\File $emailDokumenteSchulkindbetreuungAnmeldung): self
    {
        $this->emailDokumente_schulkindbetreuung_anmeldung->removeElement($emailDokumenteSchulkindbetreuungAnmeldung);

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getEmailDokumenteSchulkindbetreuungBuchung(): Collection
    {
        return $this->emailDokumente_schulkindbetreuung_buchung;
    }

    public function addEmailDokumenteSchulkindbetreuungBuchung(\App\Entity\File $emailDokumenteSchulkindbetreuungBuchung): self
    {
        if (!$this->emailDokumente_schulkindbetreuung_buchung->contains($emailDokumenteSchulkindbetreuungBuchung)) {
            $this->emailDokumente_schulkindbetreuung_buchung[] = $emailDokumenteSchulkindbetreuungBuchung;
        }

        return $this;
    }

    public function removeEmailDokumenteSchulkindbetreuungBuchung(\App\Entity\File $emailDokumenteSchulkindbetreuungBuchung): self
    {
        $this->emailDokumente_schulkindbetreuung_buchung->removeElement($emailDokumenteSchulkindbetreuungBuchung);

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getEmailDokumenteSchulkindbetreuungAnderung(): Collection
    {
        return $this->emailDokumente_schulkindbetreuung_anderung;
    }

    public function addEmailDokumenteSchulkindbetreuungAnderung(\App\Entity\File $emailDokumenteSchulkindbetreuungAnderung): self
    {
        if (!$this->emailDokumente_schulkindbetreuung_anderung->contains($emailDokumenteSchulkindbetreuungAnderung)) {
            $this->emailDokumente_schulkindbetreuung_anderung[] = $emailDokumenteSchulkindbetreuungAnderung;
        }

        return $this;
    }

    public function removeEmailDokumenteSchulkindbetreuungAnderung(\App\Entity\File $emailDokumenteSchulkindbetreuungAnderung): self
    {
        $this->emailDokumente_schulkindbetreuung_anderung->removeElement($emailDokumenteSchulkindbetreuungAnderung);

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getEmailDokumenteRechnung(): Collection
    {
        return $this->emailDokumente_rechnung;
    }

    public function addEmailDokumenteRechnung(\App\Entity\File $emailDokumenteRechnung): self
    {
        if (!$this->emailDokumente_rechnung->contains($emailDokumenteRechnung)) {
            $this->emailDokumente_rechnung[] = $emailDokumenteRechnung;
        }

        return $this;
    }

    public function removeEmailDokumenteRechnung(\App\Entity\File $emailDokumenteRechnung): self
    {
        $this->emailDokumente_rechnung->removeElement($emailDokumenteRechnung);

        return $this;
    }

    /**
     * @return Collection<int, \App\Entity\File>
     */
    public function getEmailDokumenteSchulkindbetreuungAbmeldung(): Collection
    {
        return $this->emailDokumente_schulkindbetreuung_abmeldung;
    }

    public function addEmailDokumenteSchulkindbetreuungAbmeldung(\App\Entity\File $emailDokumenteSchulkindbetreuungAbmeldung): self
    {
        if (!$this->emailDokumente_schulkindbetreuung_abmeldung->contains($emailDokumenteSchulkindbetreuungAbmeldung)) {
            $this->emailDokumente_schulkindbetreuung_abmeldung[] = $emailDokumenteSchulkindbetreuungAbmeldung;
        }

        return $this;
    }

    public function removeEmailDokumenteSchulkindbetreuungAbmeldung(\App\Entity\File $emailDokumenteSchulkindbetreuungAbmeldung): self
    {
        $this->emailDokumente_schulkindbetreuung_abmeldung->removeElement($emailDokumenteSchulkindbetreuungAbmeldung);

        return $this;
    }

    public function getSettingsEingabeDerGeschwister(): ?bool
    {
        return $this->settingsEingabeDerGeschwister;
    }

    public function setSettingsEingabeDerGeschwister(bool $settingsEingabeDerGeschwister): self
    {
        $this->settingsEingabeDerGeschwister = $settingsEingabeDerGeschwister;

        return $this;
    }

    public function getSettingsweiterePersonenberechtigte(): ?bool
    {
        return $this->settingsweiterePersonenberechtigte;
    }

    public function setSettingsweiterePersonenberechtigte(?bool $settingsweiterePersonenberechtigte): self
    {
        $this->settingsweiterePersonenberechtigte = $settingsweiterePersonenberechtigte;

        return $this;
    }

    public function getSettingsSkibSepaElektronisch(): ?bool
    {
        return $this->settings_skib_sepaElektronisch;
    }

    public function setSettingsSkibSepaElektronisch(?bool $settings_skib_sepaElektronisch): self
    {
        $this->settings_skib_sepaElektronisch = $settings_skib_sepaElektronisch;

        return $this;
    }

    public function getSettingEncryptEmailAttachment(): ?bool
    {
        return $this->settingEncryptEmailAttachment;
    }

    public function setSettingEncryptEmailAttachment(?bool $settingEncryptEmailAttachment): self
    {
        $this->settingEncryptEmailAttachment = $settingEncryptEmailAttachment;

        return $this;
    }

    public function getSettingsSkibDisableIcs(): ?bool
    {
        return $this->settings_skib_disableIcs;
    }

    public function setSettingsSkibDisableIcs(?bool $settings_skib_disableIcs): self
    {
        $this->settings_skib_disableIcs = $settings_skib_disableIcs;

        return $this;
    }

    public function getSettingsSkibChangeDocumentChangeDateShow(): ?bool
    {
        return $this->settings_skib_change_document_change_date_show;
    }

    public function setSettingsSkibChangeDocumentChangeDateShow(?bool $settings_skib_change_document_change_date_show): self
    {
        $this->settings_skib_change_document_change_date_show = $settings_skib_change_document_change_date_show;

        return $this;
    }

    public function getNoSecCodeForChangeChilds(): ?bool
    {
        return $this->NoSecCodeForChangeChilds;
    }

    public function setNoSecCodeForChangeChilds(?bool $NoSecCodeForChangeChilds): self
    {
        $this->NoSecCodeForChangeChilds = $NoSecCodeForChangeChilds;

        return $this;
    }

    public function getSettingSkibDefaultNextChange(): ?string
    {
        return $this->settingSkibDefaultNextChange;
    }

    public function setSettingSkibDefaultNextChange(?string $settingSkibDefaultNextChange): self
    {
        $this->settingSkibDefaultNextChange = $settingSkibDefaultNextChange;

        return $this;
    }

    public function getSettingsSkibShowSetStartDateOnChange(): ?bool
    {
        return $this->settingsSkibShowSetStartDateOnChange;
    }

    public function setSettingsSkibShowSetStartDateOnChange(?bool $settingsSkibShowSetStartDateOnChange): self
    {
        $this->settingsSkibShowSetStartDateOnChange = $settingsSkibShowSetStartDateOnChange;

        return $this;
    }

    public function getSkibSettingsAbmeldungEmailText(): ?string
    {
        return $this->skibSettingsAbmeldungEmailText;
    }

    public function setSkibSettingsAbmeldungEmailText(?string $skibSettingsAbmeldungEmailText): self
    {
        $this->skibSettingsAbmeldungEmailText = $skibSettingsAbmeldungEmailText;

        return $this;
    }

    public function getSkibSettingsBypassBankdaten(): ?bool
    {
        return $this->skibSettingsBypassBankdaten;
    }

    public function setSkibSettingsBypassBankdaten(?bool $skibSettingsBypassBankdaten): self
    {
        $this->skibSettingsBypassBankdaten = $skibSettingsBypassBankdaten;

        return $this;
    }

    public function getSkibSettingsFinishButtonText(): ?string
    {
        return $this->skibSettingsFinishButtonText;
    }

    public function setSkibSettingsFinishButtonText(?string $skibSettingsFinishButtonText): self
    {
        $this->skibSettingsFinishButtonText = $skibSettingsFinishButtonText;

        return $this;
    }

    public function getSettingsSkibSendGebuehrenbescheid(): bool
    {
        return $this->settingsSkibSendGebuehrenbescheid;
    }

    public function setSettingsSkibSendGebuehrenbescheid(bool $settingsSkibSendGebuehrenbescheid): self
    {
        $this->settingsSkibSendGebuehrenbescheid = $settingsSkibSendGebuehrenbescheid;

        return $this;
    }

    public function getSettingsFerienSendGebuehrenbescheid(): bool
    {
        return $this->settingsFerienSendGebuehrenbescheid;
    }

    public function setSettingsFerienSendGebuehrenbescheid(bool $settingsFerienSendGebuehrenbescheid): self
    {
        $this->settingsFerienSendGebuehrenbescheid = $settingsFerienSendGebuehrenbescheid;

        return $this;
    }

    public function getSettingsFamilienpass(): bool
    {
        return $this->settingsFamilienpass;
    }

    public function setSettingsFamilienpass(bool $settingsFamilienpass): self
    {
        $this->settingsFamilienpass = $settingsFamilienpass;

        return $this;
    }

    public function isHideChildQuestions(): ?bool
    {
        return $this->hideChildQuestions;
    }

    public function setHideChildQuestions(?bool $hideChildQuestions): self
    {
        $this->hideChildQuestions = $hideChildQuestions;

        return $this;
    }

    public function isSettingsSkibShowPopupOnRegistration(): ?bool
    {
        return $this->settingsSkibShowPopupOnRegistration;
    }

    public function setSettingsSkibShowPopupOnRegistration(?bool $settingsSkibShowPopupOnRegistration): self
    {
        $this->settingsSkibShowPopupOnRegistration = $settingsSkibShowPopupOnRegistration;

        return $this;
    }

    public function isSettingsSkibShowSonnencremeKinder(): ?bool
    {
        return $this->settingsSkibShowSonnencremeKinder;
    }

    public function setSettingsSkibShowSonnencremeKinder(?bool $settingsSkibShowSonnencremeKinder): self
    {
        $this->settingsSkibShowSonnencremeKinder = $settingsSkibShowSonnencremeKinder;

        return $this;
    }

    public function isSettingsSkibShowZeckenKinder(): ?bool
    {
        return $this->settingsSkibShowZeckenKinder;
    }

    public function setSettingsSkibShowZeckenKinder(?bool $settingsSkibShowZeckenKinder): self
    {
        $this->settingsSkibShowZeckenKinder = $settingsSkibShowZeckenKinder;

        return $this;
    }

    public function getSettingsDokumentUploadText(): ?string
    {
        return $this->settingsDokumentUploadText;
    }

    public function setSettingsDokumentUploadText(string $settingsDokumentUploadText): self
    {
        $this->settingsDokumentUploadText = $settingsDokumentUploadText;

        return $this;
    }

    public function getAutoAssignFormula(): ?string
    {
        return $this->autoAssign_formula;
    }

    public function setAutoAssignFormula(?string $autoAssign_formula): self
    {
        $this->autoAssign_formula = $autoAssign_formula;

        return $this;
    }

    public function getSettingsDokumentUploadTitle(): ?string
    {
        return $this->settingsDokumentUploadTitle;
    }

    public function setSettingsDokumentUploadTitle(?string $settingsDokumentUploadTitle): self
    {
        $this->settingsDokumentUploadTitle = $settingsDokumentUploadTitle;

        return $this;
    }

    /**
     * @return Collection<int, File>
     */
    public function getSettingsDokumentTemplates(): Collection
    {
        return $this->settingsDokumentTemplates;
    }

    public function addSettingsDokumentTemplate(File $settingsDokumentTemplate): self
    {
        if (!$this->settingsDokumentTemplates->contains($settingsDokumentTemplate)) {
            $this->settingsDokumentTemplates->add($settingsDokumentTemplate);
        }

        return $this;
    }

    public function removeSettingsDokumentTemplate(File $settingsDokumentTemplate): self
    {
        $this->settingsDokumentTemplates->removeElement($settingsDokumentTemplate);

        return $this;
    }

    public function isSettingsSkibShowPflasterKinder(): ?bool
    {
        return $this->settingsSkibShowPflasterKinder;
    }

    public function setSettingsSkibShowPflasterKinder(?bool $settingsSkibShowPflasterKinder): self
    {
        $this->settingsSkibShowPflasterKinder = $settingsSkibShowPflasterKinder;

        return $this;
    }

    public function isAllowCreateInvoiceInFuture(): ?bool
    {
        return $this->allowCreateInvoiceInFuture;
    }

    public function setAllowCreateInvoiceInFuture(?bool $allowCreateInvoiceInFuture): self
    {
        $this->allowCreateInvoiceInFuture = $allowCreateInvoiceInFuture;

        return $this;
    }

    public function isSettingsDokumentUploadEnable(): ?bool
    {
        return $this->settingsDokumentUploadEnable;
    }

    public function setSettingsDokumentUploadEnable(bool $settingsDokumentUploadEnable): self
    {
        $this->settingsDokumentUploadEnable = $settingsDokumentUploadEnable;

        return $this;
    }

    public function isParentSickReportsEnabled(): ?bool
    {
        return $this->parentSickReportsEnabled;
    }

    public function setParentSickReportsEnabled(?bool $parentSickReportsEnabled): self
    {
        $this->parentSickReportsEnabled = $parentSickReportsEnabled;

        return $this;
    }

    public function isSkipSettingShowChronicalDeseas(): ?bool
    {
        return $this->skip_setting_show_chronicalDeseas;
    }

    public function setSkipSettingShowChronicalDeseas(?bool $skip_setting_show_chronicalDeseas): self
    {
        $this->skip_setting_show_chronicalDeseas = $skip_setting_show_chronicalDeseas;

        return $this;
    }

    public function getCustomCss(): ?string
    {
        return $this->customCss;
    }

    public function setCustomCss(?string $customCss): self
    {
        $this->customCss = $customCss;

        return $this;
    }

    public function isSettingsFeatureLateRegistrationFinishMail(): ?bool
    {
        return $this->settingsFeatureLateRegistrationFinishMail;
    }

    public function setSettingsFeatureLateRegistrationFinishMail(bool $settingsFeatureLateRegistrationFinishMail): self
    {
        $this->settingsFeatureLateRegistrationFinishMail = $settingsFeatureLateRegistrationFinishMail;

        return $this;
    }

    public function isSettingsFeatureLiveScoring(): ?bool
    {
        return $this->settingsFeatureLiveScoring;
    }

    public function setSettingsFeatureLiveScoring(bool $settingsFeatureLiveScoring): self
    {
        $this->settingsFeatureLiveScoring = $settingsFeatureLiveScoring;

        return $this;
    }

    public function isSettingsFeatureChildMerge(): ?bool
    {
        return $this->settingsFeatureChildMerge;
    }

    public function setSettingsFeatureChildMerge(bool $settingsFeatureChildMerge): self
    {
        $this->settingsFeatureChildMerge = $settingsFeatureChildMerge;

        return $this;
    }

    public function isSettingsAlternativeRegistrationForm(): ?bool
    {
        return $this->settingsAlternativeRegistrationForm;
    }

    public function setSettingsAlternativeRegistrationForm(bool $settingsAlternativeRegistrationForm): self
    {
        $this->settingsAlternativeRegistrationForm = $settingsAlternativeRegistrationForm;

        return $this;
    }

    public function getSettingsAlternativeRegistrationFormUrl(): ?string
    {
        return $this->settingsAlternativeRegistrationFormUrl;
    }

    public function setSettingsAlternativeRegistrationFormUrl(?string $settingsAlternativeRegistrationFormUrl): self
    {
        $this->settingsAlternativeRegistrationFormUrl = $settingsAlternativeRegistrationFormUrl;

        return $this;
    }

    public function isSettingsFeatureInfomaExport(): ?bool
    {
        return $this->settingsFeatureInfomaExport;
    }

    public function setSettingsFeatureInfomaExport(bool $settingsFeatureInfomaExport): self
    {
        $this->settingsFeatureInfomaExport = $settingsFeatureInfomaExport;

        return $this;
    }

    public function isSettingsFeatureFinanzplusExport(): ?bool
    {
        return $this->settingsFeatureFinanzplusExport;
    }

    public function setSettingsFeatureFinanzplusExport(bool $settingsFeatureFinanzplusExport): self
    {
        $this->settingsFeatureFinanzplusExport = $settingsFeatureFinanzplusExport;

        return $this;
    }

}
