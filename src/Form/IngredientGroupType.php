<?php

namespace App\Form;

use App\Entity\IngredientGroup;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IngredientGroupType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, ['label' => 'Recipie.CreateOrUpdate.Field.IngredientGroup.name.helper'])
            ->add('ingredients', CollectionType::class, ['entry_type' => IngredientType::class, 'allow_add' => true, 'allow_delete' => true, 'by_reference' => false, 'prototype_name' => '__ingredient__', 'label' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => IngredientGroup::class]);
    }
}
