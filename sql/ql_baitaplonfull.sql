-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1:3307
-- Thời gian đã tạo: Th12 06, 2025 lúc 02:34 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `ql_baitaplon`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_detai`
--

CREATE TABLE `t_detai` (
  `madetai` int(11) NOT NULL,
  `tendetai` varchar(255) NOT NULL,
  `mota` text DEFAULT NULL,
  `soluong_sv_max` int(11) DEFAULT 1,
  `mamon` varchar(20) NOT NULL,
  `magv_huongdan` varchar(20) DEFAULT NULL,
  `namhoc` varchar(10) DEFAULT NULL,
  `nguoi_de_xuat` varchar(20) DEFAULT NULL,
  `trangthai_duyet` enum('cho_duyet','duyet','tu_choi') NOT NULL DEFAULT 'duyet',
  `lydo_tuchoi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_detai`
--

INSERT INTO `t_detai` (`madetai`, `tendetai`, `mota`, `soluong_sv_max`, `mamon`, `magv_huongdan`, `namhoc`, `nguoi_de_xuat`, `trangthai_duyet`, `lydo_tuchoi`) VALUES
(24, 'Ứng dụng quản lý sinh viên', '', 3, 'CNPM', '2356', '2025-2026', NULL, 'duyet', NULL),
(25, 'hát', '', 3, 'CNTT', '2356', '2025-2026', NULL, 'duyet', NULL),
(26, 'hay', '', 3, 'CNPM', '2314', '2025-2026', NULL, 'duyet', NULL),
(27, 'Ứng dụng quản lý sinh viên', '', 3, 'CNPM', '2314', '2025-2026', NULL, 'duyet', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_giangvien`
--

CREATE TABLE `t_giangvien` (
  `magv` varchar(20) NOT NULL,
  `hodem` varchar(100) NOT NULL,
  `ten` varchar(50) NOT NULL,
  `hocvi` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dienthoai` varchar(20) DEFAULT NULL,
  `makhoa` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_giangvien`
--

INSERT INTO `t_giangvien` (`magv`, `hodem`, `ten`, `hocvi`, `email`, `dienthoai`, `makhoa`) VALUES
('2314', 'Cao', 'Thoa', 'THs', 'ctthoa@hunre.edu.vn', '03264324324', 'CNTT'),
('2356', 'Nguyễn Văn', 'An', 'TS', 'nvan@hunre.edu.vn', '02368453', 'CNTT'),
('2421', 'Trần Thị', 'Bình', 'Ths', 'ttbinh@hunre.edu.vn', '0937463732', 'CNTT');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_khoa`
--

CREATE TABLE `t_khoa` (
  `makhoa` varchar(20) NOT NULL,
  `tenkhoa` varchar(255) NOT NULL,
  `diachi` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dienthoai` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_khoa`
--

INSERT INTO `t_khoa` (`makhoa`, `tenkhoa`, `diachi`, `email`, `dienthoai`) VALUES
('CNTT', 'Công nghệ thông tin', NULL, NULL, NULL),
('SHHC', 'Sinh Hữu cơ', 'Hunre', 'shhc@hunre.edu.vn\r\n', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_khoahoc`
--

CREATE TABLE `t_khoahoc` (
  `makhoahoc` varchar(10) NOT NULL,
  `tenkhoahoc` varchar(100) DEFAULT NULL,
  `nambatdau` year(4) DEFAULT NULL,
  `namketthuc` year(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_khoahoc`
--

INSERT INTO `t_khoahoc` (`makhoahoc`, `tenkhoahoc`, `nambatdau`, `namketthuc`) VALUES
('K23', 'Khóa 2023-2027', '2023', '2027');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_lop`
--

CREATE TABLE `t_lop` (
  `malop` varchar(50) NOT NULL,
  `tenlop` varchar(255) NOT NULL,
  `diachi` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dienthoai` varchar(20) DEFAULT NULL,
  `makhoa` varchar(20) DEFAULT NULL,
  `makhoahoc` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_lop`
--

INSERT INTO `t_lop` (`malop`, `tenlop`, `diachi`, `email`, `dienthoai`, `makhoa`, `makhoahoc`) VALUES
('CNTT', 'DH13C6', 'hunre', 'shhc@hunre.edu.vn', NULL, NULL, 'K23'),
('KT', 'DH13C7', NULL, NULL, NULL, NULL, 'K23');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_monhoc`
--

CREATE TABLE `t_monhoc` (
  `mamon` varchar(20) NOT NULL,
  `tenmon` varchar(255) NOT NULL,
  `sotc` int(11) DEFAULT NULL,
  `hinhthucthi` varchar(100) DEFAULT NULL,
  `hocky` varchar(20) DEFAULT NULL,
  `makhoa` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_monhoc`
--

INSERT INTO `t_monhoc` (`mamon`, `tenmon`, `sotc`, `hinhthucthi`, `hocky`, `makhoa`) VALUES
('CNPM', 'Công nghệ phần mềm', 3, 'Trực tuyến', '2', 'CNTT'),
('CNTT', 'Công Nghệ Thông Tin', 3, 'Bài tập lớn', '3', 'CNTT');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_nhom_btl`
--

CREATE TABLE `t_nhom_btl` (
  `manhom` int(11) NOT NULL,
  `ten_nhom` varchar(100) NOT NULL,
  `madetai` int(11) NOT NULL,
  `magv_huongdan` varchar(20) DEFAULT NULL,
  `malop` varchar(50) DEFAULT NULL,
  `trangthai` varchar(50) DEFAULT 'Đang thực hiện',
  `ghichu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_nhom_btl`
--

INSERT INTO `t_nhom_btl` (`manhom`, `ten_nhom`, `madetai`, `magv_huongdan`, `malop`, `trangthai`, `ghichu`) VALUES
(20, '66', 27, '2314', 'CNTT', 'Đang thực hiện', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_nhom_nopbai`
--

CREATE TABLE `t_nhom_nopbai` (
  `id` int(11) NOT NULL,
  `manhom` int(11) NOT NULL,
  `loaibai` enum('de_cuong','giua_ky','cuoi_ky','bao_cao','slide','source','khac') NOT NULL,
  `filename` varchar(255) NOT NULL,
  `filepath` varchar(500) NOT NULL,
  `nguoinop` varchar(20) NOT NULL,
  `ngaynop` datetime NOT NULL,
  `ghichu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_nhom_task`
--

CREATE TABLE `t_nhom_task` (
  `id` int(11) NOT NULL,
  `manhom` int(11) NOT NULL,
  `masv` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Chưa làm',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_nhom_thanhvien`
--

CREATE TABLE `t_nhom_thanhvien` (
  `id` int(11) NOT NULL,
  `manhom` int(11) NOT NULL,
  `masv` varchar(20) NOT NULL,
  `is_leader` tinyint(1) NOT NULL DEFAULT 0,
  `ngaythamgia` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_nhom_thanhvien`
--

INSERT INTO `t_nhom_thanhvien` (`id`, `manhom`, `masv`, `is_leader`, `ngaythamgia`) VALUES
(63, 20, '2311062588', 1, '2025-12-05 23:26:00'),
(64, 20, '2311062589', 0, '2025-12-05 23:26:00'),
(65, 20, '2311062590', 0, '2025-12-05 23:26:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_sinhvien`
--

CREATE TABLE `t_sinhvien` (
  `masv` varchar(20) NOT NULL,
  `hodem` varchar(100) NOT NULL,
  `ten` varchar(50) NOT NULL,
  `gioitinh` varchar(10) DEFAULT NULL,
  `namsinh` date DEFAULT NULL,
  `diachi` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `dienthoai` varchar(20) DEFAULT NULL,
  `malop` varchar(50) DEFAULT NULL,
  `is_nhomtruong` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_sinhvien`
--

INSERT INTO `t_sinhvien` (`masv`, `hodem`, `ten`, `gioitinh`, `namsinh`, `diachi`, `email`, `dienthoai`, `malop`, `is_nhomtruong`) VALUES
('2311062345', 'Hồ Trọng', 'Dũng', 'Nam', '2004-05-12', 'Hà Nội', '2311062111@hunre.edu.vn', '0912345680', 'KT', 0),
('2311062587', 'Bui Manh', 'Dung', 'Nam', '2005-01-01', 'Hà Nội', '2311062587@hunre.edu.vn', '0912345678', 'KT', 0),
('2311062588', 'Lý Trần Đắc', 'Tâm', 'Nam', '2004-05-12', 'Hà Nội', '2311062588@hunre.edu.vn', '0912345680', 'CNTT', 0),
('2311062589', 'Phan Lý', 'Tâm', 'Nam', '2004-08-21', 'Hà Nội', '2311062589@hunre.edu.vn', '0912345681', 'CNTT', 0),
('2311062590', 'Chu Phương', 'Đông', 'Nam', '2003-11-03', 'Hà Nội', '2311062590@hunre.edu.vn', '0912345682', 'CNTT', 0),
('2311062771', 'Đỗ Trung', 'Quân', 'Nam', '2005-01-01', 'Hà Nội', '2311062771@example.com', '0912345678', 'CNTT', 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_taikhoan`
--

CREATE TABLE `t_taikhoan` (
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `hoten_hienthi` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','giangvien','sinhvien') NOT NULL DEFAULT 'sinhvien',
  `trangthai` tinyint(1) DEFAULT 1,
  `magv_lienket` varchar(20) DEFAULT NULL,
  `masv_lienket` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_taikhoan`
--

INSERT INTO `t_taikhoan` (`username`, `password_hash`, `hoten_hienthi`, `email`, `role`, `trangthai`, `magv_lienket`, `masv_lienket`) VALUES
('2311062111', '$2y$10$syKIuZblIjtL/bG3lIu8POz0Pql2f.8jagPjGO/O9knvTpXxEl3Wa', 'Hồ Trọng Dũng', '2311062111@hunre.edu.vn', 'sinhvien', 1, NULL, '2311062345'),
('2311062587', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm', 'Bui Manh Dung', '2311062587@hunre.edu.vn', 'sinhvien', 1, NULL, '2311062587'),
('2311062588', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm', 'Lý Trần Đắc Tâm', '2311062588@hunre.edu.vn', 'sinhvien', 1, NULL, '2311062588'),
('2311062589', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm', 'Phan Lý Tâm', '2311062589@hunre.edu.vn', 'sinhvien', 1, NULL, '2311062589'),
('2311062590', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm', 'Chu Phương Đông', '2311062590@hunre.edu.vn', 'sinhvien', 1, NULL, '2311062590'),
('2311062772', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm', 'Đỗ Trung Quân', '2311062771@hunre.edu.vn', 'sinhvien', 1, NULL, '2311062771'),
('admin', '$2y$10$Jxga1jiBsc6YrSN2uQySt.S/ZeiCdkSVNxKAzZSzeQvyv6MwL2Gou', 'Quản lí', NULL, 'admin', 1, NULL, NULL),
('gv2314', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm', 'Cao Thoa', 'ctthoa@hunre.edu.vn', 'giangvien', 1, '2314', NULL),
('gv2356', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm\r\n', 'Nguyễn Văn An', 'nvan@hunre.edu.vn', 'giangvien', 1, '2356', NULL),
('gv2421', '$2y$10$i3ecoXo7Thlfb.nljA.JWu8R4G8HnBJVtjV3q23W164IeTDM1.aHm\r\n', 'Trần Thị Bình', 'ttbinh@hunre.edu.vn', 'giangvien', 1, '2421', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `t_thuchien_btl`
--

CREATE TABLE `t_thuchien_btl` (
  `id` int(11) NOT NULL,
  `masv` varchar(20) NOT NULL,
  `is_truongnhom` tinyint(1) NOT NULL DEFAULT 0,
  `madetai` int(11) NOT NULL,
  `diemso` float DEFAULT NULL,
  `ngaynop` datetime DEFAULT NULL,
  `file_nop` varchar(255) DEFAULT NULL,
  `trangthai` varchar(50) DEFAULT 'Đang thực hiện',
  `ghichu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `t_thuchien_btl`
--

INSERT INTO `t_thuchien_btl` (`id`, `masv`, `is_truongnhom`, `madetai`, `diemso`, `ngaynop`, `file_nop`, `trangthai`, `ghichu`) VALUES
(111, '2311062588', 1, 27, NULL, NULL, NULL, 'Đang thực hiện', 'creator:admin'),
(112, '2311062589', 0, 27, NULL, NULL, NULL, 'Đang thực hiện', 'creator:admin'),
(113, '2311062590', 0, 27, NULL, NULL, NULL, 'Đang thực hiện', 'creator:admin');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `t_detai`
--
ALTER TABLE `t_detai`
  ADD PRIMARY KEY (`madetai`),
  ADD KEY `mamon` (`mamon`),
  ADD KEY `magv_huongdan` (`magv_huongdan`);

--
-- Chỉ mục cho bảng `t_giangvien`
--
ALTER TABLE `t_giangvien`
  ADD PRIMARY KEY (`magv`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `makhoa` (`makhoa`);

--
-- Chỉ mục cho bảng `t_khoa`
--
ALTER TABLE `t_khoa`
  ADD PRIMARY KEY (`makhoa`);

--
-- Chỉ mục cho bảng `t_khoahoc`
--
ALTER TABLE `t_khoahoc`
  ADD PRIMARY KEY (`makhoahoc`);

--
-- Chỉ mục cho bảng `t_lop`
--
ALTER TABLE `t_lop`
  ADD PRIMARY KEY (`malop`),
  ADD KEY `makhoa` (`makhoa`),
  ADD KEY `makhoahoc` (`makhoahoc`);

--
-- Chỉ mục cho bảng `t_monhoc`
--
ALTER TABLE `t_monhoc`
  ADD PRIMARY KEY (`mamon`),
  ADD KEY `makhoa` (`makhoa`);

--
-- Chỉ mục cho bảng `t_nhom_btl`
--
ALTER TABLE `t_nhom_btl`
  ADD PRIMARY KEY (`manhom`),
  ADD KEY `idx_nhom_madetai` (`madetai`),
  ADD KEY `idx_nhom_magv` (`magv_huongdan`),
  ADD KEY `idx_nhom_malop` (`malop`);

--
-- Chỉ mục cho bảng `t_nhom_nopbai`
--
ALTER TABLE `t_nhom_nopbai`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_manhom` (`manhom`),
  ADD KEY `idx_loaibai` (`loaibai`),
  ADD KEY `idx_nguoinop` (`nguoinop`),
  ADD KEY `idx_ngaynop` (`ngaynop`);

--
-- Chỉ mục cho bảng `t_nhom_task`
--
ALTER TABLE `t_nhom_task`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_task_nhom` (`manhom`),
  ADD KEY `fk_task_sv` (`masv`);

--
-- Chỉ mục cho bảng `t_nhom_thanhvien`
--
ALTER TABLE `t_nhom_thanhvien`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_nhom_sv` (`manhom`,`masv`),
  ADD KEY `idx_thanhvien_manhom` (`manhom`),
  ADD KEY `idx_thanhvien_masv` (`masv`);

--
-- Chỉ mục cho bảng `t_sinhvien`
--
ALTER TABLE `t_sinhvien`
  ADD PRIMARY KEY (`masv`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `malop` (`malop`);

--
-- Chỉ mục cho bảng `t_taikhoan`
--
ALTER TABLE `t_taikhoan`
  ADD PRIMARY KEY (`username`),
  ADD UNIQUE KEY `magv_lienket` (`magv_lienket`),
  ADD UNIQUE KEY `masv_lienket` (`masv_lienket`);

--
-- Chỉ mục cho bảng `t_thuchien_btl`
--
ALTER TABLE `t_thuchien_btl`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_sv_detai` (`masv`,`madetai`),
  ADD KEY `madetai` (`madetai`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `t_detai`
--
ALTER TABLE `t_detai`
  MODIFY `madetai` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT cho bảng `t_nhom_btl`
--
ALTER TABLE `t_nhom_btl`
  MODIFY `manhom` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `t_nhom_nopbai`
--
ALTER TABLE `t_nhom_nopbai`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT cho bảng `t_nhom_task`
--
ALTER TABLE `t_nhom_task`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT cho bảng `t_nhom_thanhvien`
--
ALTER TABLE `t_nhom_thanhvien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT cho bảng `t_thuchien_btl`
--
ALTER TABLE `t_thuchien_btl`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=114;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `t_detai`
--
ALTER TABLE `t_detai`
  ADD CONSTRAINT `t_detai_ibfk_1` FOREIGN KEY (`mamon`) REFERENCES `t_monhoc` (`mamon`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `t_detai_ibfk_2` FOREIGN KEY (`magv_huongdan`) REFERENCES `t_giangvien` (`magv`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_giangvien`
--
ALTER TABLE `t_giangvien`
  ADD CONSTRAINT `t_giangvien_ibfk_1` FOREIGN KEY (`makhoa`) REFERENCES `t_khoa` (`makhoa`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_lop`
--
ALTER TABLE `t_lop`
  ADD CONSTRAINT `t_lop_ibfk_1` FOREIGN KEY (`makhoa`) REFERENCES `t_khoa` (`makhoa`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `t_lop_ibfk_2` FOREIGN KEY (`makhoahoc`) REFERENCES `t_khoahoc` (`makhoahoc`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_monhoc`
--
ALTER TABLE `t_monhoc`
  ADD CONSTRAINT `t_monhoc_ibfk_1` FOREIGN KEY (`makhoa`) REFERENCES `t_khoa` (`makhoa`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_nhom_btl`
--
ALTER TABLE `t_nhom_btl`
  ADD CONSTRAINT `fk_nhom_detai` FOREIGN KEY (`madetai`) REFERENCES `t_detai` (`madetai`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_nhom_gv` FOREIGN KEY (`magv_huongdan`) REFERENCES `t_giangvien` (`magv`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_nhom_lop` FOREIGN KEY (`malop`) REFERENCES `t_lop` (`malop`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_nhom_nopbai`
--
ALTER TABLE `t_nhom_nopbai`
  ADD CONSTRAINT `fk_nopbai_nguoinop` FOREIGN KEY (`nguoinop`) REFERENCES `t_sinhvien` (`masv`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_nopbai_nhom` FOREIGN KEY (`manhom`) REFERENCES `t_nhom_btl` (`manhom`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_nhom_task`
--
ALTER TABLE `t_nhom_task`
  ADD CONSTRAINT `fk_task_nhom` FOREIGN KEY (`manhom`) REFERENCES `t_nhom_btl` (`manhom`),
  ADD CONSTRAINT `fk_task_sv` FOREIGN KEY (`masv`) REFERENCES `t_sinhvien` (`masv`);

--
-- Các ràng buộc cho bảng `t_nhom_thanhvien`
--
ALTER TABLE `t_nhom_thanhvien`
  ADD CONSTRAINT `fk_thanhvien_nhom` FOREIGN KEY (`manhom`) REFERENCES `t_nhom_btl` (`manhom`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_thanhvien_sv` FOREIGN KEY (`masv`) REFERENCES `t_sinhvien` (`masv`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_sinhvien`
--
ALTER TABLE `t_sinhvien`
  ADD CONSTRAINT `t_sinhvien_ibfk_1` FOREIGN KEY (`malop`) REFERENCES `t_lop` (`malop`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_taikhoan`
--
ALTER TABLE `t_taikhoan`
  ADD CONSTRAINT `t_taikhoan_ibfk_1` FOREIGN KEY (`magv_lienket`) REFERENCES `t_giangvien` (`magv`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `t_taikhoan_ibfk_2` FOREIGN KEY (`masv_lienket`) REFERENCES `t_sinhvien` (`masv`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `t_thuchien_btl`
--
ALTER TABLE `t_thuchien_btl`
  ADD CONSTRAINT `t_thuchien_btl_ibfk_1` FOREIGN KEY (`masv`) REFERENCES `t_sinhvien` (`masv`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `t_thuchien_btl_ibfk_2` FOREIGN KEY (`madetai`) REFERENCES `t_detai` (`madetai`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
