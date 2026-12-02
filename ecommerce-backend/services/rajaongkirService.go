package services

import (
	"bytes"
	"encoding/json"
	"fmt"
	"io"
	"log"
	"math"
	"net/http"
	"net/url"
	"os"
	"strings"
	"time"
)

type CourierOption struct {
	Courier     string `json:"courier"`
	Service     string `json:"service"`
	Description string `json:"description"`
	Cost        int    `json:"cost"`
	ETD         string `json:"etd"` // Estimasi Hari (contoh: "1-2 HARI")
}

// CalculateShippingCost menghitung ongkos kirim via RajaOngkir API dengan otomatis fallback cerdas
func CalculateShippingCost(originCityID, destCityID string, weightGrams int, courier string) ([]CourierOption, error) {
	if weightGrams <= 0 {
		weightGrams = 1000 // default 1 kg
	}
	if courier == "" {
		courier = "jne"
	}
	courier = strings.ToLower(courier)

	apiKey := os.Getenv("RAJAONGKIR_API_KEY")

	// Jika API key tersedia, hubungi RajaOngkir API
	if apiKey != "" && apiKey != "dummy" {
		options, err := fetchRajaOngkirDirect(apiKey, originCityID, destCityID, weightGrams, courier)
		if err == nil && len(options) > 0 {
			return options, nil
		}
		log.Printf("⚠️ RajaOngkir API call fallback (err: %v), beralih ke simulasi logistik dinamis", err)
	}

	// Simulasi Logistik Dinamis (Mock Engine berbasis berat & kurir)
	return calculateDynamicFallback(courier, weightGrams), nil
}

func fetchRajaOngkirDirect(apiKey, origin, dest string, weight int, courier string) ([]CourierOption, error) {
	apiURL := "https://api.rajaongkir.com/starter/cost"

	data := url.Values{}
	data.Set("origin", origin)
	data.Set("destination", dest)
	data.Set("weight", fmt.Sprintf("%d", weight))
	data.Set("courier", courier)

	req, err := http.NewRequest("POST", apiURL, bytes.NewBufferString(data.Encode()))
	if err != nil {
		return nil, err
	}

	req.Header.Set("key", apiKey)
	req.Header.Set("content-type", "application/x-www-form-urlencoded")

	client := &http.Client{Timeout: 8 * time.Second}
	resp, err := client.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()

	if resp.StatusCode >= 400 {
		body, _ := io.ReadAll(resp.Body)
		return nil, fmt.Errorf("rajaongkir error HTTP %d: %s", resp.StatusCode, string(body))
	}

	var result struct {
		Rajaongkir struct {
			Results []struct {
				Code  string `json:"code"`
				Name  string `json:"name"`
				Costs []struct {
					Service     string `json:"service"`
					Description string `json:"description"`
					Cost        []struct {
						Value int    `json:"value"`
						Etd   string `json:"etd"`
					} `json:"cost"`
				} `json:"costs"`
			} `json:"results"`
		} `json:"rajaongkir"`
	}

	if err := json.NewDecoder(resp.Body).Decode(&result); err != nil {
		return nil, err
	}

	var options []CourierOption
	for _, res := range result.Rajaongkir.Results {
		for _, c := range res.Costs {
			if len(c.Cost) > 0 {
				etd := c.Cost[0].Etd
				if etd != "" && !strings.Contains(strings.ToUpper(etd), "HARI") {
					etd += " HARI"
				}
				options = append(options, CourierOption{
					Courier:     strings.ToUpper(res.Code),
					Service:     c.Service,
					Description: c.Description,
					Cost:        c.Cost[0].Value,
					ETD:         etd,
				})
			}
		}
	}

	return options, nil
}

// calculateDynamicFallback menghitung tarif proporsional berdasarkan berat (kg) & kurir
func calculateDynamicFallback(courier string, weightGrams int) []CourierOption {
	kg := math.Ceil(float64(weightGrams) / 1000.0)
	if kg < 1 {
		kg = 1
	}

	switch courier {
	case "pos":
		return []CourierOption{
			{
				Courier:     "POS",
				Service:     "Pos Reguler",
				Description: "Pos Indonesia Pengiriman Reguler",
				Cost:        int(9000 * kg),
				ETD:         "2 - 4 HARI",
			},
			{
				Courier:     "POS",
				Service:     "Pos Nextday",
				Description: "Pos Indonesia Layanan Cepat",
				Cost:        int(16000 * kg),
				ETD:         "1 - 2 HARI",
			},
		}
	case "tiki":
		return []CourierOption{
			{
				Courier:     "TIKI",
				Service:     "ECO",
				Description: "Economy Service",
				Cost:        int(10000 * kg),
				ETD:         "3 - 5 HARI",
			},
			{
				Courier:     "TIKI",
				Service:     "REG",
				Description: "Regular Service",
				Cost:        int(13000 * kg),
				ETD:         "2 - 3 HARI",
			},
			{
				Courier:     "TIKI",
				Service:     "ONS",
				Description: "Over Night Service",
				Cost:        int(22000 * kg),
				ETD:         "1 HARI",
			},
		}
	default: // jne
		return []CourierOption{
			{
				Courier:     "JNE",
				Service:     "OKE",
				Description: "Ongkos Kirim Ekonomis",
				Cost:        int(9000 * kg),
				ETD:         "3 - 4 HARI",
			},
			{
				Courier:     "JNE",
				Service:     "REG",
				Description: "Layanan Reguler",
				Cost:        int(12000 * kg),
				ETD:         "2 - 3 HARI",
			},
			{
				Courier:     "JNE",
				Service:     "YES",
				Description: "Yakin Esok Sampai",
				Cost:        int(24000 * kg),
				ETD:         "1 HARI",
			},
		}
	}
}
