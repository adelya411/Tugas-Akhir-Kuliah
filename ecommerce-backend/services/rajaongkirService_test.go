package services_test

import (
	"testing"

	"ecommerce-backend/services"
)

func TestCalculateShippingCost(t *testing.T) {
	tests := []struct {
		name        string
		origin      string
		dest        string
		weight      int
		courier     string
		minOptions  int
		expectedMin int
	}{
		{
			name:        "JNE 1kg default weight",
			origin:      "152", // Jakarta Barat
			dest:        "399", // Padang
			weight:      1000,
			courier:     "jne",
			minOptions:  3,     // OKE, REG, YES
			expectedMin: 9000,
		},
		{
			name:        "POS 2kg double weight calculation",
			origin:      "152",
			dest:        "399",
			weight:      2000,
			courier:     "pos",
			minOptions:  2,     // Reguler, Nextday
			expectedMin: 18000, // 9000 * 2kg
		},
		{
			name:        "TIKI 3kg calculation",
			origin:      "152",
			dest:        "399",
			weight:      3000,
			courier:     "tiki",
			minOptions:  3,     // ECO, REG, ONS
			expectedMin: 30000, // 10000 * 3kg
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			opts, err := services.CalculateShippingCost(tt.origin, tt.dest, tt.weight, tt.courier)
			if err != nil {
				t.Fatalf("CalculateShippingCost() error: %v", err)
			}
			if len(opts) < tt.minOptions {
				t.Errorf("expected at least %d options, got %d", tt.minOptions, len(opts))
			}
			if opts[0].Cost < tt.expectedMin {
				t.Errorf("expected cost >= %d, got %d", tt.expectedMin, opts[0].Cost)
			}
		})
	}
}
