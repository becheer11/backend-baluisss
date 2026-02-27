<?php

namespace App\DataFixtures;

use App\Entity\BusinessHours;
use App\Entity\RDV;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        // 1. Admin User
        $admin = new User();
        $admin->setEmail('admin@balius.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $hashedPassword = $this->passwordHasher->hashPassword($admin, 'admin123');
        $admin->setPassword($hashedPassword);
        $manager->persist($admin);

        // 2. Default Business Hours
        $hours = new BusinessHours();
        $hours->setOpenTime('09:00');
        $hours->setCloseTime('17:00');
        $hours->setIsActive(true);
        $manager->persist($hours);

        // 3. Sample RDVs
        $serviceTypes = ['Fast Service', 'Diagnostics', 'Engine Replacement', 'Reclamation'];
        $statuses = ['pending', 'confirmed', 'cancelled'];

        for ($i = 0; $i < 5; $i++) {
            $rdv = new RDV();
            $rdv->setFirstName('Client' . $i);
            $rdv->setLastName('Sample' . $i);
            $rdv->setPhone('2165412345' . $i);
            $rdv->setMatricule('123 TN ' . (1000 + $i));
            $rdv->setCarModel('Model ' . $i);
            $rdv->setMotorType($i % 2 === 0 ? 'Diesel' : 'Essence');
            $rdv->setServiceType($serviceTypes[$i % 4]);
            $rdv->setStatus($statuses[$i % 3]);
            
            // RDV createdAt is handled by lifecycle callbacks

            if ($rdv->getServiceType() !== 'Reclamation') {
                $rdv->setAppointmentDate((new \DateTime())->modify("+$i days"));
            }

            $manager->persist($rdv);
        }

        $manager->flush();
    }
}
