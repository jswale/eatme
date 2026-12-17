<?php

namespace App\Form;

use App\Entity\StepGroup;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StepGroupType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, ['label' => 'Recipie.CreateOrUpdate.Field.StepGroup.name.helper'])
            ->add('steps', CollectionType::class, ['entry_type' => StepType::class, 'allow_add' => true, 'allow_delete' => true, 'by_reference' => false, 'prototype_name' => '__step__', 'label' => false]);

        // steps are read in the order of their ids: renumbering the lines as they are sent moves the texts
        $builder->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
            $data = $event->getData();
            if (\is_array($data['steps'] ?? null)) {
                $data['steps'] = array_values($data['steps']);
                $event->setData($data);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => StepGroup::class]);
    }
}
