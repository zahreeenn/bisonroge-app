-- public."admin" definition

-- Drop table

-- DROP TABLE public."admin";

CREATE TABLE public."admin" (
	id serial4 NOT NULL,
	username varchar(50) NOT NULL,
	"password" varchar(255) NOT NULL,
	CONSTRAINT admin_id_not_null NOT NULL id,
	CONSTRAINT admin_password_not_null NOT NULL password,
	CONSTRAINT admin_pkey PRIMARY KEY (id),
	CONSTRAINT admin_username_key UNIQUE (username),
	CONSTRAINT admin_username_not_null NOT NULL username
);


-- public.kategori_produk definition

-- Drop table

-- DROP TABLE public.kategori_produk;

CREATE TABLE public.kategori_produk (
	id_kategori varchar(10) NOT NULL,
	nama_kategori varchar(30) NOT NULL,
	deskripsi text NULL,
	CONSTRAINT kategori_produk_id_kategori_not_null NOT NULL id_kategori,
	CONSTRAINT kategori_produk_nama_kategori_not_null NOT NULL nama_kategori,
	CONSTRAINT kategori_produk_pkey PRIMARY KEY (id_kategori)
);


-- public.pelanggan definition

-- Drop table

-- DROP TABLE public.pelanggan;

CREATE TABLE public.pelanggan (
	pelanggan_id varchar(12) NOT NULL,
	nama_pelanggan varchar(50) NOT NULL,
	no_telepon_pelanggan varchar(15) NOT NULL,
	alamat_pelanggan varchar(100) NOT NULL,
	CONSTRAINT pelanggan_alamat_pelanggan_not_null NOT NULL alamat_pelanggan,
	CONSTRAINT pelanggan_nama_pelanggan_not_null NOT NULL nama_pelanggan,
	CONSTRAINT pelanggan_no_telepon_pelanggan_not_null NOT NULL no_telepon_pelanggan,
	CONSTRAINT pelanggan_pelanggan_id_not_null NOT NULL pelanggan_id,
	CONSTRAINT pelanggan_pkey PRIMARY KEY (pelanggan_id)
);


-- public.pengaturan_web definition

-- Drop table

-- DROP TABLE public.pengaturan_web;

CREATE TABLE public.pengaturan_web (
	id serial4 NOT NULL,
	nama_website varchar(100) NULL,
	logo_file varchar(255) NULL,
	CONSTRAINT pengaturan_web_id_not_null NOT NULL id,
	CONSTRAINT pengaturan_web_pkey PRIMARY KEY (id)
);


-- public.produk definition

-- Drop table

-- DROP TABLE public.produk;

CREATE TABLE public.produk (
	id_produk varchar(10) NOT NULL,
	nama_produk varchar(50) NOT NULL,
	deskripsi text NULL,
	harga numeric(12, 2) NOT NULL,
	id_brand varchar(10) NOT NULL,
	id_kategori varchar(10) NOT NULL,
	gambar varchar(255) NULL,
	stok int4 DEFAULT 10 NULL,
	is_one_of_one int4 DEFAULT 0 NULL,
	CONSTRAINT produk_harga_not_null NOT NULL harga,
	CONSTRAINT produk_id_brand_not_null NOT NULL id_brand,
	CONSTRAINT produk_id_kategori_not_null NOT NULL id_kategori,
	CONSTRAINT produk_id_produk_not_null NOT NULL id_produk,
	CONSTRAINT produk_nama_produk_not_null NOT NULL nama_produk,
	CONSTRAINT produk_pkey PRIMARY KEY (id_produk),
	CONSTRAINT produk_id_kategori_fkey FOREIGN KEY (id_kategori) REFERENCES public.kategori_produk(id_kategori)
);


-- public.transaksi_penjualan definition

-- Drop table

-- DROP TABLE public.transaksi_penjualan;

CREATE TABLE public.transaksi_penjualan (
	transaksi_penjualan_id varchar(20) NOT NULL,
	pelanggan_id varchar(12) NOT NULL,
	tanggal_penjualan date NOT NULL,
	total_harga_jual int4 NOT NULL,
	metode_pembayaran varchar(50) NULL,
	no_batch varchar(50) DEFAULT 'Batch 01'::character varying NULL,
	status_pesanan varchar(30) DEFAULT 'Pending'::character varying NULL,
	CONSTRAINT transaksi_penjualan_pelanggan_id_not_null NOT NULL pelanggan_id,
	CONSTRAINT transaksi_penjualan_pkey PRIMARY KEY (transaksi_penjualan_id),
	CONSTRAINT transaksi_penjualan_tanggal_penjualan_not_null NOT NULL tanggal_penjualan,
	CONSTRAINT transaksi_penjualan_total_harga_jual_check CHECK ((total_harga_jual >= 0)),
	CONSTRAINT transaksi_penjualan_total_harga_jual_not_null NOT NULL total_harga_jual,
	CONSTRAINT transaksi_penjualan_transaksi_penjualan_id_not_null NOT NULL transaksi_penjualan_id,
	CONSTRAINT transaksi_penjualan_pelanggan_id_fkey FOREIGN KEY (pelanggan_id) REFERENCES public.pelanggan(pelanggan_id)
);


-- public.ulasan_produk definition

-- Drop table

-- DROP TABLE public.ulasan_produk;

CREATE TABLE public.ulasan_produk (
	id_ulasan serial4 NOT NULL,
	id_produk varchar(50) NULL,
	nama_pembeli varchar(100) NOT NULL,
	rating int4 NULL,
	komentar text NULL,
	tanggal_ulasan timestamp DEFAULT CURRENT_TIMESTAMP NULL,
	CONSTRAINT ulasan_produk_id_ulasan_not_null NOT NULL id_ulasan,
	CONSTRAINT ulasan_produk_nama_pembeli_not_null NOT NULL nama_pembeli,
	CONSTRAINT ulasan_produk_pkey PRIMARY KEY (id_ulasan),
	CONSTRAINT ulasan_produk_rating_check CHECK (((rating >= 1) AND (rating <= 5))),
	CONSTRAINT ulasan_produk_id_produk_fkey FOREIGN KEY (id_produk) REFERENCES public.produk(id_produk) ON DELETE CASCADE
);


-- public.varian_produk definition

-- Drop table

-- DROP TABLE public.varian_produk;

CREATE TABLE public.varian_produk (
	id_varian serial4 NOT NULL,
	id_produk varchar(50) NULL,
	ukuran varchar(20) NOT NULL,
	stok_ukuran int4 DEFAULT 0 NOT NULL,
	CONSTRAINT varian_produk_id_varian_not_null NOT NULL id_varian,
	CONSTRAINT varian_produk_pkey PRIMARY KEY (id_varian),
	CONSTRAINT varian_produk_stok_ukuran_not_null NOT NULL stok_ukuran,
	CONSTRAINT varian_produk_ukuran_not_null NOT NULL ukuran,
	CONSTRAINT varian_produk_id_produk_fkey FOREIGN KEY (id_produk) REFERENCES public.produk(id_produk) ON DELETE CASCADE
);


-- public.detail_penjualan definition

-- Drop table

-- DROP TABLE public.detail_penjualan;

CREATE TABLE public.detail_penjualan (
	transaksi_penjualan_id varchar(20) NOT NULL,
	produk_jadi_id varchar(12) NOT NULL,
	jumlah int4 NOT NULL,
	sub_total_penjualan int4 NOT NULL,
	CONSTRAINT detail_penjualan_jumlah_check CHECK ((jumlah > 0)),
	CONSTRAINT detail_penjualan_jumlah_not_null NOT NULL jumlah,
	CONSTRAINT detail_penjualan_produk_jadi_id_not_null NOT NULL produk_jadi_id,
	CONSTRAINT detail_penjualan_sub_total_penjualan_check CHECK ((sub_total_penjualan >= 0)),
	CONSTRAINT detail_penjualan_sub_total_penjualan_not_null NOT NULL sub_total_penjualan,
	CONSTRAINT detail_penjualan_transaksi_penjualan_id_not_null NOT NULL transaksi_penjualan_id,
	CONSTRAINT detail_penjualan_produk_jadi_id_fkey FOREIGN KEY (produk_jadi_id) REFERENCES public.produk(id_produk),
	CONSTRAINT detail_penjualan_transaksi_penjualan_id_fkey FOREIGN KEY (transaksi_penjualan_id) REFERENCES public.transaksi_penjualan(transaksi_penjualan_id) ON DELETE CASCADE
);