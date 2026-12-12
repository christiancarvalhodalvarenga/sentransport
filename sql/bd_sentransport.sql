-- SenTransport : MPD MySQL/MariaDB (d'après le MLD du cours SIBD 1)
CREATE DATABASE IF NOT EXISTS bd_sentransport CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bd_sentransport;
SET FOREIGN_KEY_CHECKS=0;
DROP VIEW IF EXISTS v_reste_a_payer;
DROP TABLE IF EXISTS PAIEMENT, RESERVATION, CONDUIRE, VOYAGE, CHAUFFEUR, CAR, LIGNE, CLIENT;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE CLIENT (
  numClient    INT AUTO_INCREMENT PRIMARY KEY,
  nomClient    VARCHAR(50)  NOT NULL,
  prenomClient VARCHAR(50)  NOT NULL,
  telephone    VARCHAR(15)  NOT NULL UNIQUE,
  email        VARCHAR(100),
  motDePasse   VARCHAR(255) NOT NULL,            -- ajout applicatif (S'authentifier)
  role         ENUM('client','agent','admin') NOT NULL DEFAULT 'client'
);
CREATE TABLE LIGNE (
  codeLigne    VARCHAR(10) PRIMARY KEY,
  villeDepart  VARCHAR(40) NOT NULL,
  villeArrivee VARCHAR(40) NOT NULL,
  distanceKm   INT CHECK (distanceKm > 0)
);
CREATE TABLE CAR (
  immatriculation VARCHAR(15) PRIMARY KEY,
  marque          VARCHAR(30) NOT NULL,
  nbPlaces        INT NOT NULL CHECK (nbPlaces BETWEEN 10 AND 80)
);
CREATE TABLE CHAUFFEUR (
  matricule       VARCHAR(10) PRIMARY KEY,
  nomChauffeur    VARCHAR(50) NOT NULL,
  prenomChauffeur VARCHAR(50) NOT NULL,
  numPermis       VARCHAR(20) NOT NULL UNIQUE
);
CREATE TABLE VOYAGE (
  numVoyage       VARCHAR(15) PRIMARY KEY,
  dateDepart      DATE NOT NULL,
  heureDepart     TIME NOT NULL,
  prixBase        INT UNSIGNED NOT NULL CHECK (prixBase > 0),
  codeLigne       VARCHAR(10) NOT NULL,
  immatriculation VARCHAR(15) NOT NULL,
  FOREIGN KEY (codeLigne) REFERENCES LIGNE(codeLigne),
  FOREIGN KEY (immatriculation) REFERENCES CAR(immatriculation)
);
CREATE TABLE CONDUIRE (
  numVoyage VARCHAR(15),
  matricule VARCHAR(10),
  role ENUM('titulaire','relais') NOT NULL,
  PRIMARY KEY (numVoyage, matricule),
  FOREIGN KEY (numVoyage) REFERENCES VOYAGE(numVoyage),
  FOREIGN KEY (matricule) REFERENCES CHAUFFEUR(matricule)
);
CREATE TABLE RESERVATION (
  numRes    INT AUTO_INCREMENT PRIMARY KEY,
  dateRes   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  numSiege  INT NOT NULL,
  statut    ENUM('en attente','confirmee','annulee') NOT NULL DEFAULT 'en attente',
  numClient INT NOT NULL,
  numVoyage VARCHAR(15) NOT NULL,
  UNIQUE (numVoyage, numSiege),                  -- RG7
  FOREIGN KEY (numClient) REFERENCES CLIENT(numClient),
  FOREIGN KEY (numVoyage) REFERENCES VOYAGE(numVoyage)
);
CREATE TABLE PAIEMENT (
  numPaiement  INT AUTO_INCREMENT PRIMARY KEY,
  datePaiement DATETIME NOT NULL,
  montant      INT UNSIGNED NOT NULL,
  modePaiement ENUM('Wave','Orange Money','Especes') NOT NULL,
  numRes       INT NOT NULL,
  FOREIGN KEY (numRes) REFERENCES RESERVATION(numRes) ON DELETE CASCADE
);
CREATE INDEX idx_voyage_date ON VOYAGE (dateDepart, codeLigne);
CREATE VIEW v_reste_a_payer AS
SELECT r.numRes, c.nomClient, v.prixBase,
       COALESCE(SUM(p.montant),0) AS dejaPaye,
       v.prixBase - COALESCE(SUM(p.montant),0) AS resteAPayer
FROM RESERVATION r
JOIN CLIENT c ON c.numClient = r.numClient
JOIN VOYAGE v ON v.numVoyage = r.numVoyage
LEFT JOIN PAIEMENT p ON p.numRes = r.numRes
GROUP BY r.numRes, c.nomClient, v.prixBase;

-- ===== Données de démonstration (mot de passe de tous les comptes : sentransport) =====
INSERT INTO CLIENT (nomClient,prenomClient,telephone,email,motDePasse,role) VALUES
('Ndiaye','Awa','+221771234567','awa@example.sn','$2y$12$Wn8h.UkN2dDGCypDyM.vFuLGP.Ab89EwHc73NWa87PJoBHo//zgPy','client'),
('Diop','Moussa','+221709876543','moussa@example.sn','$2y$12$Wn8h.UkN2dDGCypDyM.vFuLGP.Ab89EwHc73NWa87PJoBHo//zgPy','client'),
('Fall','Fatou','+221765551234',NULL,'$2y$12$Wn8h.UkN2dDGCypDyM.vFuLGP.Ab89EwHc73NWa87PJoBHo//zgPy','client'),
('Administrateur','SenTransport','+221770000000','admin@sentransport.sn','$2y$12$Wn8h.UkN2dDGCypDyM.vFuLGP.Ab89EwHc73NWa87PJoBHo//zgPy','admin'),
('Guichet','Agent','+221770000001','guichet@sentransport.sn','$2y$12$Wn8h.UkN2dDGCypDyM.vFuLGP.Ab89EwHc73NWa87PJoBHo//zgPy','agent');
INSERT INTO LIGNE VALUES
('DKR-TH','Dakar','Thiès',70),('DKR-SL','Dakar','Saint-Louis',265),('DKR-TB','Dakar','Touba',194),
('DKR-KL','Dakar','Kaolack',190),('DKR-ZG','Dakar','Ziguinchor',450);
INSERT INTO CAR VALUES
('DK-4521-BC','Toyota Coaster',30),('DK-1180-AD','Mercedes Tourismo',50),
('DK-7733-EF','Hyundai County',25),('DK-2095-GH','Yutong ZK6',45);
INSERT INTO CHAUFFEUR VALUES
('CH001','Sow','Ibrahima','P-100245'),('CH002','Ba','Cheikh','P-100388'),
('CH003','Sarr','Ousmane','P-100412'),('CH004','Gueye','Mamadou','P-100590');
INSERT INTO VOYAGE VALUES
('V-DKR-TH-001',DATE_ADD(CURDATE(),INTERVAL 1 DAY),'08:00',2000,'DKR-TH','DK-7733-EF'),
('V-DKR-SL-001',DATE_ADD(CURDATE(),INTERVAL 1 DAY),'07:30',7500,'DKR-SL','DK-4521-BC'),
('V-DKR-TB-001',DATE_ADD(CURDATE(),INTERVAL 2 DAY),'06:00',5000,'DKR-TB','DK-1180-AD'),
('V-DKR-KL-001',DATE_ADD(CURDATE(),INTERVAL 2 DAY),'09:00',4500,'DKR-KL','DK-2095-GH'),
('V-DKR-ZG-001',DATE_ADD(CURDATE(),INTERVAL 3 DAY),'18:00',12000,'DKR-ZG','DK-1180-AD'),
('V-DKR-TH-002',DATE_ADD(CURDATE(),INTERVAL 4 DAY),'14:00',2000,'DKR-TH','DK-7733-EF'),
('V-DKR-SL-002',DATE_ADD(CURDATE(),INTERVAL 5 DAY),'07:30',7500,'DKR-SL','DK-4521-BC'),
('V-DKR-TB-002',DATE_ADD(CURDATE(),INTERVAL 6 DAY),'06:00',5000,'DKR-TB','DK-2095-GH');
INSERT INTO CONDUIRE VALUES
('V-DKR-TH-001','CH001','titulaire'),('V-DKR-SL-001','CH002','titulaire'),('V-DKR-SL-001','CH003','relais'),
('V-DKR-TB-001','CH004','titulaire'),('V-DKR-KL-001','CH001','titulaire'),('V-DKR-ZG-001','CH002','titulaire'),
('V-DKR-ZG-001','CH004','relais');
INSERT INTO RESERVATION (numSiege,statut,numClient,numVoyage) VALUES
(14,'confirmee',1,'V-DKR-SL-001'),(15,'confirmee',2,'V-DKR-SL-001'),(3,'en attente',3,'V-DKR-SL-001'),
(1,'confirmee',1,'V-DKR-TH-001'),(7,'confirmee',2,'V-DKR-TB-001');
INSERT INTO PAIEMENT (datePaiement,montant,modePaiement,numRes) VALUES
(NOW(),7500,'Wave',1),(NOW(),7500,'Orange Money',2),(NOW(),2000,'Especes',4),(NOW(),5000,'Wave',5),(NOW(),3000,'Especes',3);
