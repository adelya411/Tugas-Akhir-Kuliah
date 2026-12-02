package models

import "gorm.io/gorm"

type User struct {
	gorm.Model

	NamaLengkap   string `json:"nama_lengkap" gorm:"type:varchar(100);not null"`
	Username      string `json:"username" gorm:"type:varchar(50);uniqueIndex;not null"`
	Email         string `json:"email" gorm:"type:varchar(100);uniqueIndex;not null"`
	Password      string `json:"-" gorm:"type:varchar(255);not null"` // jangan expose
	JenisKelamin string `json:"jenis_kelamin" gorm:"type:varchar(20);default:null"`
	JenisPengguna string `json:"jenis_pengguna" gorm:"type:enum('Petani','Pelanggan');index;not null"`
	NoTelepon     string `json:"no_telepon" gorm:"type:varchar(20);uniqueIndex"`
	Alamat        string `json:"alamat" gorm:"type:text"`
	// JenisKelamin  string `json:"jenis_kelamin" gorm:"type:enum('Laki-laki','Perempuan','Lainnya');default:null"`
}
