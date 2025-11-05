-- Create bonds table if not exists
CREATE TABLE IF NOT EXISTS `bonds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bond_name` varchar(255) NOT NULL,
  `issuer` varchar(255) NOT NULL,
  `face_value` decimal(15,2) NOT NULL,
  `coupon_rate` decimal(5,2) NOT NULL,
  `yield` decimal(5,2) NOT NULL,
  `maturity_date` date NOT NULL,
  `bond_type` varchar(50) NOT NULL,
  `rating` varchar(20) NOT NULL,
  `min_investment` decimal(15,2) NOT NULL,
  `available_units` int(11) NOT NULL,
  `description` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample bond data
INSERT INTO `bonds` (`bond_name`, `issuer`, `face_value`, `coupon_rate`, `yield`, `maturity_date`, `bond_type`, `rating`, `min_investment`, `available_units`, `description`) VALUES
('Government Treasury Bond 2025', 'US Treasury', 1000.00, 3.50, 3.65, '2025-06-15', 'Government', 'AAA', 1000.00, 500, 'US Treasury bonds with 3.5% coupon rate maturing in 2025'),
('Corporate Bond XYZ', 'XYZ Corporation', 5000.00, 5.75, 6.00, '2027-03-20', 'Corporate', 'AA', 5000.00, 200, 'High-grade corporate bonds from XYZ Corporation with attractive yield'),
('Municipal Bond Series A', 'City of Springfield', 2000.00, 4.25, 4.40, '2026-09-30', 'Municipal', 'A+', 2000.00, 150, 'Tax-exempt municipal bonds issued by the City of Springfield'),
('High-Yield Corporate Bond', 'ABC Industries', 10000.00, 7.50, 7.80, '2028-11-15', 'Corporate', 'BB+', 10000.00, 75, 'Higher yield corporate bonds with moderate risk profile'),
('Green Energy Bond', 'Renewable Energy Corp', 3000.00, 4.80, 5.00, '2029-05-10', 'Corporate', 'BBB', 3000.00, 100, 'Bonds supporting renewable energy projects with environmental benefits'),
('Short-Term Treasury Note', 'US Treasury', 1000.00, 2.75, 2.85, '2024-02-28', 'Government', 'AAA', 1000.00, 300, 'Short-term US Treasury notes maturing in 2024'),
('Infrastructure Development Bond', 'National Infrastructure Authority', 5000.00, 5.25, 5.40, '2030-12-01', 'Government', 'AA+', 5000.00, 120, 'Bonds funding critical infrastructure development projects'),
('Corporate Bond Series B', 'Global Tech Enterprises', 2500.00, 6.00, 6.20, '2026-07-15', 'Corporate', 'A', 2500.00, 180, 'Medium-term corporate bonds from leading technology company');