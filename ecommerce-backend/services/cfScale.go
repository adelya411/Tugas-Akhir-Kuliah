package services

import (
	"errors"
	"strconv"
	"strings"
)

// CertaintyValue mengubah label kepastian menjadi nilai 0..1
func CertaintyValue(label string) (float64, error) {
	l := strings.ToLower(strings.TrimSpace(label))
	l = strings.ReplaceAll(l, "_", " ")

	// 1️⃣ kalau input angka (misal "0.6")
	if v, err := strconv.ParseFloat(l, 64); err == nil {
		if v < 0 || v > 1 {
			return 0, errors.New("nilai numerik harus antara 0 dan 1")
		}
		return round2(v), nil
	}

	// 2️⃣ mapping label → nilai
	mapping := map[string]float64{
		//warna
		"pekat"				: 1.0, 
		"cukup pekat"		: 0.8, 
		"agak pudar"		: 0.6,
	    "sedikit pucat"		: 0.4, 
		"pucat"				: 0.2, 
		"sangat pucat"		: 0.0,

		//tekstur
		"padat"				: 1.0, 
		"cukup padat"		: 0.8, 
		"kurang padat"		: 0.6, 
		"agak lembek"		: 0.4, 
		"lembek"			: 0.2, 
		"hancur"			: 0.0, 

		//aroma
		"segar"				: 1.0, 
		"cukup segar"		: 0.8, 
		"aroma kurang"		: 0.6, 
		"sedikit bau asing"	: 0.4, 
		"bau menyengat"		: 0.2, 
		"bau busuk"			: 0.0, 

		//ukuran
		"besar"				: 1.0,  
		"cukup besar"		: 0.8, 
		"ukuran normal"		: 0.6, 
		"campuran besar kecil": 0.4, 
		"dominan kecil"		: 0.2, 
		"kecil"				: 0.0, 

		//kerusakan
		"utuh"				: 1.0, 
		"sedikit tersayat"	: 0.8, 
		"ada tersayat ringan" : 0.6, 
		"banyak tersayat"	: 0.4, 
		"tersayat setengah"	: 0.2, 
		"busuk"				: 0.0, 

		//umur simpan
		"kering tahan lama"	: 1.0,  
		"cukup kering"		: 0.8, 
		"kering standar"	: 0.6, 
		"agak lembab"		: 0.4, 
		"lembab"			: 0.2, 
		"basah"				: 0.0, 
	}

	if v, ok := mapping[l]; ok {
		return v, nil
	}

	return 0, errors.New("nilai tidak dikenali")
}
