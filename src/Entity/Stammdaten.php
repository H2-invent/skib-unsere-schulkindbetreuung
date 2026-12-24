<?php

namespace App\Entity;

use App\Repository\StammdatenRepository;
use App\Service\Berechnung\Discount;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\GroupSequenceProviderInterface;

// importing @Encrypted annotation
#[ORM\Table]
#[ORM\Index(name: 'idx_tracing', columns: ['tracing'])]
#[ORM\Index(name: 'idx_tracing_of_last_year', columns: ['tracing_of_last_year'])]
#[ORM\Entity(repositoryClass: StammdatenRepository::class)]
#[Assert\GroupSequenceProvider]
class Stammdaten implements GroupSequenceProviderInterface
{

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    /**
     * @var int
     */
    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $name;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $vorname;

    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $strasse;

    #[ORM\Column(type: 'text', nullable: true)]
    private $adresszusatz;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'integer', nullable: true)]
    private $einkommen = 0;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'datetime', nullable: true)]
    private $created_at;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $kinderImKiga = false;

    #[ORM\Column(type: 'text')]
    private $uid;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $angemeldet = false;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $buk = false;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $beruflicheSituation;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $notfallkontakt;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean', nullable: true)]
    #[Assert\NotBlank(groups: ['SchulkindSepa'])]
    private $sepaInfo;

    #[Assert\Iban(groups: ['Schulkind'])]
    #[Assert\NotBlank(groups: ['Schulkind', 'SchulkindSepa'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $iban;

    #[ORM\OneToMany(targetEntity: Kind::class, mappedBy: 'eltern')]
    private $kinds;

    #[Assert\Bic(groups: ['Schulkind'])]
    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(groups: ['Schulkind', 'SchulkindSepa'])]
    private $bic;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(groups: ['Schulkind', 'SchulkindSepa'])]
    private $kontoinhaber;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $fin = false;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'boolean', nullable: true)]
    private $gdpr;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[Assert\Regex(pattern: '/\b(?!01000|99999)(0[1-9]\d{3}|[1-9]\d{4})\b/i', groups: ['all'])]
    #[ORM\Column(type: 'integer', nullable: true)]
    private $plz;

    #[Groups(['assign_formula_sample'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $stadt;

    #[ORM\Column(type: 'text', nullable: true)]
    private $secCode;

    #[Groups(['assign_formula_sample'])]
    #[Assert\Email(groups: ['all'])]
    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $email;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean', nullable: true)]
    private $alleinerziehend;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $abholberechtigter;

    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $notfallName;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $emailConfirmed = false;

    #[ORM\Column(type: 'text', nullable: true)]
    private $confirmationCode;

    #[ORM\Column(type: 'boolean')]
    private $confirmEmailSend = false;

    #[ORM\Column(type: 'text', nullable: true)]
    private $resendEmail;

    #[ORM\OneToMany(targetEntity: Rechnung::class, mappedBy: 'stammdaten')]
    private $rechnungs;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean')]
    private $saved = false;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'integer')]
    private $history = 0;

    #[ORM\Column(type: 'string', nullable: true)]
    private $tracing;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'datetime', nullable: true)]
    private $endedAt;

    #[ORM\Column(type: 'text', nullable: true)]
    private $ipAdresse;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'datetime', nullable: true)]
    private $confirmDate;

    #[ORM\OneToMany(targetEntity: Payment::class, mappedBy: 'stammdaten')]
    private $paymentFerien;


    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $language;

    #[Assert\NotBlank(groups: ['all'])]
    #[ORM\Column(type: 'text', nullable: true)]
    private $phoneNumber;

    #[ORM\OneToMany(targetEntity: Kundennummern::class, mappedBy: 'stammdaten')]
    private $kundennummerns;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(groups: ['kindInKiga'])]
    private $kigaOfKids;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\NotBlank(groups: ['internal'])]
    #[Assert\IdenticalTo(groups: ['internal'], propertyPath: 'email')]
    #[Assert\Email]
    private $emailDoubleInput;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'integer', nullable: true)]
    private $anzahlKindergeldempfanger = 0;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'boolean', nullable: true)]
    private $sozialhilfeEmpanger = false;

    #[ORM\OneToMany(targetEntity: Personenberechtigter::class, mappedBy: 'stammdaten', orphanRemoval: true, cascade: ['persist'])]
    private $personenberechtigters;

    #[ORM\OneToMany(targetEntity: Geschwister::class, mappedBy: 'stammdaten', orphanRemoval: true, cascade: ['persist'])]
    private $geschwisters;

    #[Groups(['assign_formula_sample'])]
    #[ORM\Column(type: 'date', nullable: true)]
    private $startDate;

    #[ORM\Column(type: 'string', nullable: true)]
    private $tracingOfLastYear;

    #[ORM\ManyToMany(targetEntity: File::class, fetch: 'EAGER')]
    private Collection $file;

    /**
     * @var list<string>|null values of {@see Discount}
     */
    #[ORM\Column(nullable: true)]
    private ?array $discounts = [];

    public function __construct()
    {

        $this->kinds = new ArrayCollection();
        $this->rechnungen = new ArrayCollection();
        $this->rechnungs = new ArrayCollection();
        $this->paymentsFerien = new ArrayCollection();
        $this->paymentFerien = new ArrayCollection();
        $this->kundennummerns = new ArrayCollection();
        $this->personenberechtigters = new ArrayCollection();
        $this->geschwisters = new ArrayCollection();
        $this->file = new ArrayCollection();

    }

    public function __toString()
    {
        return $this->tracing;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getVorname(): ?string
    {
        return $this->vorname;
    }

    public function setVorname(?string $vorname): self
    {
        $this->vorname = $vorname;

        return $this;
    }

    public function getStrasse(): ?string
    {
        return $this->strasse;
    }

    public function setStrasse(?string $strasse): self
    {
        $this->strasse = $strasse;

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

    public function getEinkommen(): ?int
    {
        return $this->einkommen;
    }

    public function setEinkommen(int $einkommen): self
    {
        $this->einkommen = $einkommen;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTimeInterface $created_at): self
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getKinderImKiga(): ?bool
    {
        return $this->kinderImKiga;
    }

    public function setKinderImKiga(bool $kinderImKiga): self
    {
        $this->kinderImKiga = $kinderImKiga;

        return $this;
    }

    public function getUid(): ?string
    {
        return $this->uid;
    }

    public function setUid(string $uid): self
    {
        $this->uid = $uid;

        return $this;
    }

    public function getAngemeldet(): ?bool
    {
        return $this->angemeldet;
    }

    public function setAngemeldet(bool $angemeldet): self
    {
        $this->angemeldet = $angemeldet;

        return $this;
    }

    public function getBuk(): ?bool
    {
        return $this->buk;
    }

    public function setBuk(bool $buk): self
    {
        $this->buk = $buk;

        return $this;
    }

    public function getBeruflicheSituation(): ?string
    {
        return $this->beruflicheSituation;
    }

    public function getBeruflicheSituationString(): ?string
    {
        return match ($this->beruflicheSituation) {
            '1' => 'Alleinerziehender Elternteil /Erziehungsberechtigter ist berufstätig',
            '2' => 'Alleinerziehender Elternteil / Erziehungsberechtigter ist arbeitssuchend',
            '3' => 'Beide Elternteile / Erziehungsberechtigte sind berufstätig',
            '4' => 'Beide Elternteile / Erziehungsberechtigte sind arbeitssuchend',
            '5' => 'Ein Elternteil / Erziehungsberechtigter ist berufstätig // arbeitssuchend',
            default => null,
        };
    }

    public function setBeruflicheSituation(?string $beruflicheSituation): self
    {
        $this->beruflicheSituation = $beruflicheSituation;

        return $this;
    }

    public function getNotfallkontakt(): ?string
    {
        return $this->notfallkontakt;
    }

    public function setNotfallkontakt(?string $notfallkontakt): self
    {
        $this->notfallkontakt = $notfallkontakt;

        return $this;
    }

    public function getSepaInfo(): ?bool
    {
        return $this->sepaInfo;
    }

    public function setSepaInfo(?bool $sepaInfo): self
    {
        $this->sepaInfo = $sepaInfo;

        return $this;
    }

    public function getIban(): ?string
    {
        return $this->iban;
    }

    public function setIban(?string $iban): self
    {
        $this->iban = $iban;

        return $this;
    }

    /**
     * @return Collection|Kind[]
     */
    public function getKinds(): Collection
    {
        return $this->kinds;
    }

    public function addKind(Kind $kind): self
    {
        if (!$this->kinds->contains($kind)) {
            $this->kinds[] = $kind;
            $kind->setEltern($this);
        }

        return $this;
    }

    public function removeKind(Kind $kind): self
    {
        if ($this->kinds->contains($kind)) {
            $this->kinds->removeElement($kind);
            // set the owning side to null (unless already changed)
            if ($kind->getEltern() === $this) {
                $kind->setEltern(null);
            }
        }

        return $this;
    }

    public function getBic(): ?string
    {
        return $this->bic;
    }

    public function setBic(?string $bic): self
    {
        $this->bic = $bic;

        return $this;
    }

    public function getKontoinhaber(): ?string
    {
        return $this->kontoinhaber;
    }

    public function setKontoinhaber(?string $kontoinhaber): self
    {
        $this->kontoinhaber = $kontoinhaber;

        return $this;
    }

    public function getFin(): ?bool
    {
        return $this->fin;
    }

    public function setFin(bool $fin): self
    {
        $this->fin = $fin;

        return $this;
    }

    public function getGdpr(): ?bool
    {
        return $this->gdpr;
    }

    public function setGdpr(?bool $gdpr): self
    {
        $this->gdpr = $gdpr;

        return $this;
    }

    public function getPlz(): ?int
    {
        return $this->plz;
    }

    public function setPlz(?string $plz): self
    {
        $this->plz = $plz;

        return $this;
    }

    public function getStadt(): ?string
    {
        return $this->stadt;
    }

    public function setStadt(?string $stadt): self
    {
        $this->stadt = $stadt;

        return $this;
    }

    public function getSecCode(): ?string
    {
        return $this->secCode;
    }

    public function setSecCode(?string $secCode): self
    {
        $this->secCode = $secCode;

        return $this;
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


    public function getAlleinerziehend(): ?bool
    {
        return $this->alleinerziehend;
    }

    public function setAlleinerziehend(?bool $alleinerziehend): self
    {
        $this->alleinerziehend = $alleinerziehend;
        return $this;
    }

    public function getEmailConfirmed(): ?bool
    {
        return $this->emailConfirmed;
    }

    public function setEmailConfirmed(bool $emailConfirmed): self
    {
        $this->emailConfirmed = $emailConfirmed;
        return $this;
    }


    public function getAbholberechtigter(): ?string
    {
        return $this->abholberechtigter;
    }

    public function setAbholberechtigter(?string $abholberechtigter): self
    {
        $this->abholberechtigter = $abholberechtigter;
        return $this;
    }

    public function getConfirmationCode(): ?string
    {
        return $this->confirmationCode;
    }

    public function setConfirmationCode(string $confirmationCode): self
    {
        $this->confirmationCode = $confirmationCode;
        return $this;
    }


    public function getNotfallName(): ?string
    {
        return $this->notfallName;
    }

    public function setNotfallName(?string $notfallName): self
    {
        $this->notfallName = $notfallName;
        return $this;
    }

    public function getConfirmEmailSend(): ?bool
    {
        return $this->confirmEmailSend;
    }

    public function setConfirmEmailSend(bool $confirmEmailSend): self
    {
        $this->confirmEmailSend = $confirmEmailSend;

        return $this;
    }

    public function getResendEmail(): ?string
    {
        return $this->resendEmail;
    }

    public function setResendEmail(?string $resendEmail): self
    {
        $this->resendEmail = $resendEmail;
        return $this;
    }

    /**
     * @return Collection|Rechnung[]
     */
    public function getRechnungs(): Collection
    {
        return $this->rechnungs;
    }

    public function addRechnung(Rechnung $rechnung): self
    {
        if (!$this->rechnungs->contains($rechnung)) {
            $this->rechnungs[] = $rechnung;
            $rechnung->setStammdaten($this);
        }

        return $this;
    }

    public function removeRechnung(Rechnung $rechnung): self
    {
        if ($this->rechnungs->contains($rechnung)) {
            $this->rechnungs->removeElement($rechnung);
            // set the owning side to null (unless already changed)
            if ($rechnung->getStammdaten() === $this) {
                $rechnung->setStammdaten(null);
            }
        }

        return $this;
    }

    public function getSaved(): ?bool
    {
        return $this->saved;
    }

    public function setSaved(bool $saved): self
    {
        $this->saved = $saved;

        return $this;
    }

    public function getHistory(): ?int
    {
        return $this->history;
    }

    public function setHistory(int $history): self
    {
        $this->history = $history;

        return $this;
    }

    public function getTracing(): ?string
    {
        return $this->tracing;
    }

    public function setTracing(?string $tracing): self
    {
        $this->tracing = $tracing;

        return $this;
    }

    public function getEndedAt(): ?\DateTimeInterface
    {
        return $this->endedAt;
    }

    public function setEndedAt(?\DateTimeInterface $endedAt): self
    {
        $this->endedAt = $endedAt;

        return $this;
    }

    public function getIpAdresse(): ?string
    {
        return $this->ipAdresse;
    }

    public function setIpAdresse(?string $ipAdresse): self
    {
        $this->ipAdresse = $ipAdresse;

        return $this;
    }

    public function getConfirmDate(): ?\DateTimeInterface
    {
        return $this->confirmDate;
    }

    public function setConfirmDate(?\DateTimeInterface $confirmDate): self
    {
        $this->confirmDate = $confirmDate;

        return $this;
    }

    /**
     * @return Collection|Payment[]
     */
    public function getPaymentFerien(): Collection
    {
        return $this->paymentFerien;
    }

    /**
     * @return Collection|Payment[]
     */
    public function getPaymentFerienforOrg(Organisation $organisation): ?Payment
    {
        foreach ($this->paymentFerien as $data) {
            if ($data->getOrganisation() == $organisation) {
                return $data;
            }
        }
        return null;
    }

    public function addPaymentFerien(Payment $paymentFerien): self
    {
        if (!$this->paymentFerien->contains($paymentFerien)) {
            $this->paymentFerien[] = $paymentFerien;
            $paymentFerien->setStammdaten($this);
        }

        return $this;
    }

    public function removePaymentFerien(Payment $paymentFerien): self
    {
        if ($this->paymentFerien->contains($paymentFerien)) {
            $this->paymentFerien->removeElement($paymentFerien);
            // set the owning side to null (unless already changed)
            if ($paymentFerien->getStammdaten() === $this) {
                $paymentFerien->setStammdaten(null);
            }
        }

        return $this;
    }


    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): self
    {
        $this->language = $language;

        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): self
    {
        $this->phoneNumber = $phoneNumber;

        return $this;
    }

    /**
     * @return Collection|Kundennummern[]
     */
    public function getKundennummerns(): Collection
    {
        return $this->kundennummerns;
    }

    public function addKundennummern(Kundennummern $kundennummern): self
    {
        if (!$this->kundennummerns->contains($kundennummern)) {
            $this->kundennummerns[] = $kundennummern;
            $kundennummern->setStammdaten($this);
        }

        return $this;
    }

    public function removeKundennummern(Kundennummern $kundennummern): self
    {
        if ($this->kundennummerns->contains($kundennummern)) {
            $this->kundennummerns->removeElement($kundennummern);
            // set the owning side to null (unless already changed)
            if ($kundennummern->getStammdaten() === $this) {
                $kundennummern->setStammdaten(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Kundennummern[]
     */
    public function getKundennummerForOrg($orgId)
    {
        $kn = $this->kundennummerns;
        foreach ($kn as $data) {
            if ($data->getOrganisation()->getId() == $orgId) {
                return $data;
            }
        }
    }

    public function getKigaOfKids(): ?string
    {
        return $this->kigaOfKids;
    }

    public function setKigaOfKids(?string $kigaOfKids): self
    {
        $this->kigaOfKids = $kigaOfKids;
        return $this;
    }

    public function getEmailDoubleInput(): ?string
    {
        return $this->emailDoubleInput;
    }

    public function setEmailDoubleInput(?string $emailDoubleInput): self
    {
        $this->emailDoubleInput = $emailDoubleInput;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getGroupSequence():array
    {
        return [
            ['all',
                $this->kinderImKiga === true ? 'kindInKiga' : 'notKindinKiga'],
        ];
    }

    public function getAnzahlKindergeldempfanger(): ?int
    {
        return $this->anzahlKindergeldempfanger;
    }

    public function setAnzahlKindergeldempfanger(?int $anzahlKindergeldempfanger): self
    {
        $this->anzahlKindergeldempfanger = $anzahlKindergeldempfanger;

        return $this;
    }

    public function getSozialhilfeEmpanger(): ?bool
    {
        return $this->sozialhilfeEmpanger;
    }

    public function setSozialhilfeEmpanger(?bool $sozialhilfeEmpanger): self
    {
        $this->sozialhilfeEmpanger = $sozialhilfeEmpanger;

        return $this;
    }

    /**
     * @return Collection<int, Personenberechtigter>
     */
    public function getPersonenberechtigters(): Collection
    {
        return $this->personenberechtigters;
    }

    public function addPersonenberechtigter(Personenberechtigter $personenberechtigter): self
    {
        if (!$this->personenberechtigters->contains($personenberechtigter)) {
            $this->personenberechtigters[] = $personenberechtigter;
            $personenberechtigter->setStammdaten($this);
        }

        return $this;
    }

    public function removePersonenberechtigter(Personenberechtigter $personenberechtigter): self
    {
        if ($this->personenberechtigters->removeElement($personenberechtigter)) {
            // set the owning side to null (unless already changed)
            if ($personenberechtigter->getStammdaten() === $this) {
                $personenberechtigter->setStammdaten(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Geschwister>
     */
    public function getGeschwisters(): Collection
    {
        return $this->geschwisters;
    }

    public function addGeschwister(Geschwister $geschwister): self
    {
        if (!$this->geschwisters->contains($geschwister)) {
            $this->geschwisters[] = $geschwister;
            $geschwister->setStammdaten($this);
        }

        return $this;
    }

    public function removeGeschwister(Geschwister $geschwister): self
    {
        if ($this->geschwisters->removeElement($geschwister)) {
            // set the owning side to null (unless already changed)
            if ($geschwister->getStammdaten() === $this) {
                $geschwister->setStammdaten(null);
            }
        }

        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function setStartDate(?\DateTimeInterface $startDate): self
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getTracingOfLastYear(): ?string
    {
        return $this->tracingOfLastYear;
    }

    public function setTracingOfLastYear(?string $tracingOfLastYear): self
    {
        $this->tracingOfLastYear = $tracingOfLastYear;

        return $this;
    }

    /**
     * @return Collection<int, File>
     */
    public function getFile(): Collection
    {
        return $this->file;
    }

    public function addFile(File $file): self
    {
        if (!$this->file->contains($file)) {
            $this->file->add($file);
        }

        return $this;
    }

    public function removeFile(File $file): self
    {
        $this->file->removeElement($file);

        return $this;
    }

    /**
     * @return Discount[]
     */
    public function getDiscounts(): array
    {
        $discounts = [];
        foreach ($this->discounts ?? [] as $value) {
            $discount = Discount::tryFrom($value);
            if ($discount !== null) {
                $discounts[] = $discount;
            }
        }

        return $discounts;
    }

    public function addDiscount(Discount $discount): static
    {
        if (!in_array($discount, $this->discounts, true)) {
            $this->discounts[] = $discount->value;
        }

        return $this;
    }

    /**
     * @param Discount[] $discounts
     */
    public function setDiscounts(array $discounts): static
    {
        $values = [];
        foreach ($discounts as $discount) {
            if (!$discount instanceof Discount) {
                throw new InvalidArgumentException('Discount of unknown type given');
            }
            $values[] = $discount->value;
        }
        $this->discounts = $values;

        return $this;
    }

}
