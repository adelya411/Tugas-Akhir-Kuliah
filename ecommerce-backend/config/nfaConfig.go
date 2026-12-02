package config

import (
	"os"
)

type NFAConfig struct {
	BaseURL          string
	APIKey           string
	HargaEndpoint    string
	KomoditasBawang  string
	DefaultWilayah   string
	DefaultMarket    string
	FetchIntervalMin string
	Timezone         string
}

func LoadNFAConfig() *NFAConfig {
	return &NFAConfig{
		BaseURL:          os.Getenv("NFA_API_BASE_URL"),
		APIKey:           os.Getenv("NFA_API_KEY"),
		HargaEndpoint:    os.Getenv("NFA_HARGA_ENDPOINT"),
		KomoditasBawang:  os.Getenv("NFA_KOMODITAS_BAWANG_MERAH"),
		DefaultWilayah:   os.Getenv("NFA_DEFAULT_WILAYAH"),
		DefaultMarket:    os.Getenv("NFA_DEFAULT_MARKET_TYPE"),
		FetchIntervalMin: os.Getenv("NFA_FETCH_INTERVAL_MINUTES"),
		Timezone:         os.Getenv("NFA_TIMEZONE"),
	}
}
