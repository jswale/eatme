<?php

namespace App\Form;

use App\Entity\Timer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TimerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, ['label' => 'Timer.Field.name'])
            ->add('value', null, ['label' => 'Timer.Field.duration', 'attr' => ['placeholder' => 'Recipie.CreateOrUpdate.Field.Timer.value.helper']]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Timer::class]);
    }
}
