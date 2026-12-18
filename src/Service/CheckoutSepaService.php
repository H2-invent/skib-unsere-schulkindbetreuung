<?php

namespace App\Service;

use App\Entity\Payment;
use App\Entity\PaymentSepa;

use App\Entity\Stammdaten;
use Doctrine\ORM\EntityManagerInterface;


// <- Add this

class CheckoutSepaService
{


    private $em;

    private $paymentService;

    public function __construct(CheckoutPaymentService $checkoutPaymentService, EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
        $this->paymentService = $checkoutPaymentService;
    }

    public function generateSepaPayment(Stammdaten $stammdaten, PaymentSepa $paymentSepa, $ipAdress, Payment $payment): bool
    {
       try {
       // remove all paymants from the payment Type (sepa ans Braintree)
        $this->paymentService->cleanPayment($payment);
        $payment->setSepa($paymentSepa);
        $payment->setBezahlt($payment->getSumme());
        $payment->setFinished(true);
        $payment->setArtString('SEPA');
        $this->em->persist($payment);
        $this->em->flush();
        return true;
         } catch (\Exception $e) {
             return false;
        }


    }


}
