<?php

namespace App\Services;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Filegeneric;
use App\Entity\Filegenericinstant;

class FilegenericService
{
    private $em;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->em = $entityManager;
    }

    public function saveFiles($message, $files, $datas)
    {
        if ($files->get('filegeneric')) :

            foreach ($files->get('filegeneric') as $key => $uploadedFile) {
                $data = isset($datas[$key]) ? $datas[$key] : null;
                $this->saveFile($message, $uploadedFile['file'], $data);
            }
        $this->em->clear();

        return $this->em->getRepository('App:Message')->find($message->getId());
        endif;

        return $message;
    }

    public function saveFile($message, $file, $data)
    {
        if (isset($file)) {
            $File = new Filegeneric();
            $originalname = $file->getClientOriginalName();
            // $extension      = pathinfo($originalname, PATHINFO_EXTENSION);
            $size = $file->getSize();
            /*
            $mime = $file->getMimeType();
            if($mime == "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"){
                $mime = "application/vnd.ms-excel";
            }
            $File->setExtension($mime);*/
            if (null !== $file) {
                $File->setFile($file);
            }
            if (null !== $data['libelle']) {
                $File->setLibelle($data['libelle']);
            }
            if (null !== $data['type']) {
                $File->setType($data['type']);
            }
            $File->setMessage($message);
            $File->setOriginalName($originalname);
            $File->setUser($message->getAuthor());
            $File->setProject($message->getProject());
            $File->setSize($size);
            $this->em->persist($File);
            $this->em->flush();

            return $File;
        }

        return false;
    }

    public function transferFiles($message, $files)
    {
        foreach ($files as $key => $file) {
            $File = new Filegeneric();
            $originalname = $file->getOriginalName();
            // $extension      = pathinfo($originalname, PATHINFO_EXTENSION);
            $size = $file->getSize();
            $File->setExtension($file->getExtension());
            $File->setExtensionfile($file->getExtensionfile());
            $File->setType("FILE");
            $File->setMessage($message);
            $File->setContentUrl($file->getContentUrl());
            $File->setOriginalName($originalname);
            $File->setUser($message->getAuthor());
            $File->setProject($message->getProject());
            $File->setSize($size);
            $message->addFilegenericTransfer($File);
            if($message->getText() == "" || $message->getText() == null){
                $message->setText("Message transféré");
            }
            /*
            $this->em->persist($File);
            $this->em->flush();
            */
        }
        $this->em->persist($message);
        $this->em->flush();

        return $this->em->getRepository('App:Message')->find($message->getId());
    }

    public function transferFile($message, $file)
    {
            $File = new Filegeneric();
            $originalname = $file->getOriginalName();
            // $extension      = pathinfo($originalname, PATHINFO_EXTENSION);
            $size = $file->getSize();
            $File->setExtension($file->getExtension());
            $File->setExtensionfile($file->getExtensionfile());
            $File->setType("FILE");
            $File->setMessage($message);
            $File->setContentUrl($file->getContentUrl());
            $File->setOriginalName($originalname);
            $File->setUser($message->getAuthor());
            $File->setProject($message->getProject());
            $File->setSize($size);
            $message->addFilegenericTransfer($File);
            if($message->getText() == "" || $message->getText() == null){
                $message->setText("Message transféré");
            }
        $this->em->persist($message);
        $this->em->flush();

        return $this->em->getRepository('App:Message')->find($message->getId());
    }

    public function transferFilesInstant($message, $files)
    {
        foreach ($files as $key => $file) {
            $File = new Filegenericinstant();
            $originalname = $file->getOriginalName();
            // $extension      = pathinfo($originalname, PATHINFO_EXTENSION);
            $size = $file->getSize();
            $File->setExtensionfile($file->getExtensionfile());
            $File->setExtension($file->getExtension());
            $File->setType("FILE");
            $File->setMessage($message);
            $File->setContentUrl($file->getContentUrl());
            $File->setOriginalName($originalname);
            $File->setUser($message->getAuthor());
            $File->setProject($message->getProject());
            $File->setSize($size);
            $message->addFilegenericTransfer($File);
            if($message->getText() == "" || $message->getText() == null){
                $message->setText("Message transféré");
            }
            /*
            $this->em->persist($File);
            $this->em->flush();
            */
        }
        $this->em->persist($message);
        $this->em->flush();

        return $this->em->getRepository('App:MessageInstant')->find($message->getId());
    }

    public function transferFileInstant($message, $file)
    {
            $File = new Filegenericinstant();
            $originalname = $file->getOriginalName();
            // $extension      = pathinfo($originalname, PATHINFO_EXTENSION);
            $size = $file->getSize();
            $File->setExtensionfile($file->getExtensionfile());
            $File->setExtension($file->getExtension());
            $File->setType("FILE");
            $File->setMessage($message);
            $File->setContentUrl($file->getContentUrl());
            $File->setOriginalName($originalname);
            $File->setUser($message->getAuthor());
            $File->setProject($message->getProject());
            $File->setSize($size);
            $message->addFilegenericTransfer($File);
            if($message->getText() == "" || $message->getText() == null){
                $message->setText("Message transféré");
            }
        $this->em->persist($message);
        $this->em->flush();

        return $this->em->getRepository('App:MessageInstant')->find($message->getId());
    }
}
