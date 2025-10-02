-- phpMyAdmin SQL Dump
-- version 4.7.4
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le :  mer. 01 oct. 2025 à 19:25
-- Version du serveur :  10.1.28-MariaDB
-- Version de PHP :  7.1.11

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données :  `microfinance_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `avaliseur`
--

CREATE TABLE `avaliseur` (
  `id_av` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `relation_client` varchar(100) DEFAULT NULL,
  `cni` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `caution`
--

CREATE TABLE `caution` (
  `id_caution` int(11) NOT NULL,
  `type_caution` varchar(100) DEFAULT NULL,
  `valeur` decimal(14,2) DEFAULT NULL,
  `piece_comptable` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `client`
--

CREATE TABLE `client` (
  `id_cl` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `date_inscription` date DEFAULT NULL,
  `id_employe` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `client`
--

INSERT INTO `client` (`id_cl`, `nom`, `prenom`, `telephone`, `photo`, `adresse`, `email`, `date_inscription`, `id_employe`) VALUES
(1, 'desire', 'desire', '12345678', NULL, 'buterere', 'desire@gmail.com', '2025-10-01', NULL),
(3, 'desire', 'desire', '12345678', NULL, 'desire', 'desire1@gmail.com', '2025-10-01', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `compte`
--

CREATE TABLE `compte` (
  `id_comp` int(11) NOT NULL,
  `num` varchar(80) NOT NULL,
  `date_ouverture` date DEFAULT NULL,
  `frais_ouverture` decimal(12,2) DEFAULT NULL,
  `solde` decimal(12,2) DEFAULT '0.00',
  `type` enum('courant','epargne') NOT NULL,
  `id_cl` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `compte`
--

INSERT INTO `compte` (`id_comp`, `num`, `date_ouverture`, `frais_ouverture`, `solde`, `type`, `id_cl`) VALUES
(1, 'ACC202510014236', '2025-10-01', '0.00', '220000.00', 'courant', 1),
(2, 'ACC202510018924', '2025-10-01', '0.00', '200000.00', 'courant', 3);

-- --------------------------------------------------------

--
-- Structure de la table `conf_type`
--

CREATE TABLE `conf_type` (
  `id_conf` int(11) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `taux` decimal(6,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `credit`
--

CREATE TABLE `credit` (
  `id_cre` int(11) NOT NULL,
  `id_type_cred` int(11) DEFAULT NULL,
  `id_cl` int(11) DEFAULT NULL,
  `nombre_tranche` int(11) DEFAULT '1',
  `mode_paiement` varchar(100) DEFAULT NULL,
  `num_credit` varchar(100) DEFAULT NULL,
  `montant` decimal(14,2) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `etat` varchar(50) DEFAULT NULL,
  `taux_interet` decimal(6,2) DEFAULT NULL,
  `duree` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `credit`
--

INSERT INTO `credit` (`id_cre`, `id_type_cred`, `id_cl`, `nombre_tranche`, `mode_paiement`, `num_credit`, `montant`, `date_debut`, `date_fin`, `etat`, `taux_interet`, `duree`) VALUES
(1, NULL, 1, 12, NULL, 'CRE202510017928', '200000.00', '2025-10-01', '2026-10-01', 'actif', NULL, NULL),
(2, NULL, 3, 12, NULL, 'CRE202510019505', '100000.00', '2025-10-01', '2026-10-01', 'actif', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `document`
--

CREATE TABLE `document` (
  `id_doc` int(11) NOT NULL,
  `nom` varchar(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `employe`
--

CREATE TABLE `employe` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `payment`
--

CREATE TABLE `payment` (
  `id_payment` int(11) NOT NULL,
  `id_cre` int(11) DEFAULT NULL,
  `date_payment` date DEFAULT NULL,
  `montant_total` decimal(14,2) DEFAULT NULL,
  `montant_principal` decimal(14,2) DEFAULT NULL,
  `montant_interet` decimal(14,2) DEFAULT NULL,
  `remboursement` decimal(14,2) DEFAULT NULL,
  `piece_comptable` varchar(255) DEFAULT NULL,
  `penalite` decimal(12,2) DEFAULT NULL,
  `p_paye` varchar(50) DEFAULT NULL,
  `l_paye` varchar(50) DEFAULT NULL,
  `pl_paye` varchar(50) DEFAULT NULL,
  `etat` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `payment`
--

INSERT INTO `payment` (`id_payment`, `id_cre`, `date_payment`, `montant_total`, `montant_principal`, `montant_interet`, `remboursement`, `piece_comptable`, `penalite`, `p_paye`, `l_paye`, `pl_paye`, `etat`) VALUES
(1, 2, '2025-10-01', '50000.00', '40000.00', '10000.00', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `id_comp` int(11) NOT NULL,
  `type` enum('depot','retrait','transfert') NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `date_transaction` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `type_credit`
--

CREATE TABLE `type_credit` (
  `id_type_cred` int(11) NOT NULL,
  `type_nom` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `user`
--

CREATE TABLE `user` (
  `id_user` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','employe','client') DEFAULT 'client',
  `id_cl` int(11) DEFAULT NULL,
  `id_emp` int(11) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `est_actif` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Déchargement des données de la table `user`
--

INSERT INTO `user` (`id_user`, `username`, `password`, `role`, `id_cl`, `id_emp`, `date_creation`, `est_actif`) VALUES
(4, 'admin', '$2y$10$QzMTJIO24NtVVyroBpMzcOaQe9EXJqNdHAKfa3avAuBSybXuPiQUS', 'admin', NULL, NULL, '2025-09-23 18:12:37', 1),
(5, 'desiredesire', '$2y$10$1nLiI7R7JdEUxi6EXnwz2eTeic18jqSarxqjnG3RI/Mkg8CtmyhHe', 'client', 3, NULL, '2025-10-01 13:15:48', 1);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `avaliseur`
--
ALTER TABLE `avaliseur`
  ADD PRIMARY KEY (`id_av`),
  ADD UNIQUE KEY `cni` (`cni`);

--
-- Index pour la table `caution`
--
ALTER TABLE `caution`
  ADD PRIMARY KEY (`id_caution`);

--
-- Index pour la table `client`
--
ALTER TABLE `client`
  ADD PRIMARY KEY (`id_cl`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_client_id_cl` (`id_cl`),
  ADD KEY `fk_client_employe` (`id_employe`);

--
-- Index pour la table `compte`
--
ALTER TABLE `compte`
  ADD PRIMARY KEY (`id_comp`),
  ADD UNIQUE KEY `num` (`num`),
  ADD KEY `idx_compte_id_cl` (`id_cl`);

--
-- Index pour la table `conf_type`
--
ALTER TABLE `conf_type`
  ADD PRIMARY KEY (`id_conf`);

--
-- Index pour la table `credit`
--
ALTER TABLE `credit`
  ADD PRIMARY KEY (`id_cre`),
  ADD UNIQUE KEY `num_credit` (`num_credit`),
  ADD KEY `id_type_cred` (`id_type_cred`),
  ADD KEY `idx_credit_id_cl` (`id_cl`),
  ADD KEY `idx_credit_etat` (`etat`);

--
-- Index pour la table `document`
--
ALTER TABLE `document`
  ADD PRIMARY KEY (`id_doc`);

--
-- Index pour la table `employe`
--
ALTER TABLE `employe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id_payment`),
  ADD KEY `idx_payment_id_cre` (`id_cre`);

--
-- Index pour la table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `idx_transactions_id_comp` (`id_comp`);

--
-- Index pour la table `type_credit`
--
ALTER TABLE `type_credit`
  ADD PRIMARY KEY (`id_type_cred`);

--
-- Index pour la table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `id_cl` (`id_cl`),
  ADD KEY `id_emp` (`id_emp`),
  ADD KEY `idx_user_username` (`username`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `avaliseur`
--
ALTER TABLE `avaliseur`
  MODIFY `id_av` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `caution`
--
ALTER TABLE `caution`
  MODIFY `id_caution` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `client`
--
ALTER TABLE `client`
  MODIFY `id_cl` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `compte`
--
ALTER TABLE `compte`
  MODIFY `id_comp` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `conf_type`
--
ALTER TABLE `conf_type`
  MODIFY `id_conf` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `credit`
--
ALTER TABLE `credit`
  MODIFY `id_cre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `document`
--
ALTER TABLE `document`
  MODIFY `id_doc` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `employe`
--
ALTER TABLE `employe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `payment`
--
ALTER TABLE `payment`
  MODIFY `id_payment` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `type_credit`
--
ALTER TABLE `type_credit`
  MODIFY `id_type_cred` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `client`
--
ALTER TABLE `client`
  ADD CONSTRAINT `fk_client_employe` FOREIGN KEY (`id_employe`) REFERENCES `user` (`id_user`);

--
-- Contraintes pour la table `compte`
--
ALTER TABLE `compte`
  ADD CONSTRAINT `compte_ibfk_1` FOREIGN KEY (`id_cl`) REFERENCES `client` (`id_cl`) ON DELETE CASCADE;

--
-- Contraintes pour la table `credit`
--
ALTER TABLE `credit`
  ADD CONSTRAINT `credit_ibfk_1` FOREIGN KEY (`id_type_cred`) REFERENCES `type_credit` (`id_type_cred`) ON DELETE SET NULL,
  ADD CONSTRAINT `credit_ibfk_2` FOREIGN KEY (`id_cl`) REFERENCES `client` (`id_cl`) ON DELETE CASCADE;

--
-- Contraintes pour la table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`id_cre`) REFERENCES `credit` (`id_cre`) ON DELETE CASCADE;

--
-- Contraintes pour la table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`id_comp`) REFERENCES `compte` (`id_comp`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `user_ibfk_1` FOREIGN KEY (`id_cl`) REFERENCES `client` (`id_cl`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_ibfk_2` FOREIGN KEY (`id_emp`) REFERENCES `employe` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
