package services_test

import (
	"math"
	"testing"

	"ecommerce-backend/services"
)

// TestCombineCF menguji algoritma kombinasi Certainty Factor
func TestCombineCF(t *testing.T) {
	tests := []struct {
		name     string
		factors  []services.Factor
		expected float64
	}{
		{
			name:     "Empty factors slice returns 0.0",
			factors:  []services.Factor{},
			expected: 0.0,
		},
		{
			name: "Single factor calculation (0.8 * 0.5 = 0.40)",
			factors: []services.Factor{
				{Value: 0.8, Weight: 0.5},
			},
			expected: 0.40,
		},
		{
			name: "Two factors combined: cf = cf1 + cf2*(1-cf1) -> 0.40 + 0.30*(0.60) = 0.58",
			factors: []services.Factor{
				{Value: 0.8, Weight: 0.5}, // evidence = 0.40
				{Value: 0.6, Weight: 0.5}, // evidence = 0.30 -> cf = 0.40 + 0.30*(1-0.40) = 0.58
			},
			expected: 0.58,
		},
		{
			name: "Three factors combined sequentially",
			factors: []services.Factor{
				{Value: 1.0, Weight: 0.6}, // evidence = 0.60 -> cf = 0.60
				{Value: 1.0, Weight: 0.4}, // evidence = 0.40 -> cf = 0.60 + 0.40*(0.40) = 0.76
				{Value: 0.5, Weight: 0.5}, // evidence = 0.25 -> cf = 0.76 + 0.25*(0.24) = 0.82
			},
			expected: 0.82,
		},
		{
			name: "Negative and >1 values are properly clamped to [0, 1]",
			factors: []services.Factor{
				{Value: -0.5, Weight: 0.5}, // clamped value: 0.0 -> evidence: 0.0
				{Value: 2.0, Weight: 1.5},  // clamped: 1.0 * 1.0 = 1.0 -> cf = 1.0
			},
			expected: 1.00,
		},
		{
			name: "All zero values return 0.0",
			factors: []services.Factor{
				{Value: 0.0, Weight: 0.8},
				{Value: 0.5, Weight: 0.0},
			},
			expected: 0.0,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			got := services.CombineCF(tt.factors)
			if math.Abs(got-tt.expected) > 0.001 {
				t.Errorf("CombineCF() = %v, expected %v", got, tt.expected)
			}
		})
	}
}

// TestNormalize menguji fungsi normalisasi nilai
func TestNormalize(t *testing.T) {
	tests := []struct {
		name     string
		value    float64
		max      float64
		expected float64
	}{
		{
			name:     "Standard normalization (50/100 = 0.50)",
			value:    50,
			max:      100,
			expected: 0.50,
		},
		{
			name:     "Max is zero returns 0.0",
			value:    50,
			max:      0,
			expected: 0.0,
		},
		{
			name:     "Max is negative returns 0.0",
			value:    50,
			max:      -10,
			expected: 0.0,
		},
		{
			name:     "Value exceeds max is clamped to 1.0",
			value:    150,
			max:      100,
			expected: 1.0,
		},
		{
			name:     "Value negative is clamped to 0.0",
			value:    -25,
			max:      100,
			expected: 0.0,
		},
	}

	for _, tt := range tests {
		t.Run(tt.name, func(t *testing.T) {
			got := services.Normalize(tt.value, tt.max)
			if math.Abs(got-tt.expected) > 0.001 {
				t.Errorf("Normalize(%v, %v) = %v, expected %v", tt.value, tt.max, got, tt.expected)
			}
		})
	}
}

// TestEligibilityCategory menguji klasifikasi kelayakan produk dari nilai CF
func TestEligibilityCategory(t *testing.T) {
	tests := []struct {
		cf       float64
		expected string
	}{
		{cf: 0.95, expected: "Sangat layak dijual"},
		{cf: 0.80, expected: "Sangat layak dijual"},
		{cf: 0.79, expected: "Layak jual"},
		{cf: 0.60, expected: "Layak jual"},
		{cf: 0.59, expected: "Perlu pengecekan lebih lanjut"},
		{cf: 0.40, expected: "Perlu pengecekan lebih lanjut"},
		{cf: 0.39, expected: "Tidak layak jual"},
		{cf: 0.00, expected: "Tidak layak jual"},
	}

	for _, tt := range tests {
		t.Run(tt.expected, func(t *testing.T) {
			got := services.EligibilityCategory(tt.cf)
			if got != tt.expected {
				t.Errorf("EligibilityCategory(%v) = %q, expected %q", tt.cf, got, tt.expected)
			}
		})
	}
}

// TestCertaintyValue menguji konversi label linguistik ke nilai numerik
func TestCertaintyValue(t *testing.T) {
	// 1. Pengujian label linguistik
	validLabels := map[string]float64{
		"pekat":             1.0,
		"cukup pekat":       0.8,
		"pucat":             0.2,
		"padat":             1.0,
		"kurang padat":      0.6,
		"hancur":            0.0,
		"segar":             1.0,
		"bau busuk":         0.0,
		"besar":             1.0,
		"kecil":             0.0,
		"utuh":              1.0,
		"busuk":             0.0,
		"kering tahan lama": 1.0,
		"basah":             0.0,
	}

	for label, expected := range validLabels {
		t.Run("Label: "+label, func(t *testing.T) {
			val, err := services.CertaintyValue(label)
			if err != nil {
				t.Fatalf("CertaintyValue(%q) returned unexpected error: %v", label, err)
			}
			if math.Abs(val-expected) > 0.001 {
				t.Errorf("CertaintyValue(%q) = %v, expected %v", label, val, expected)
			}
		})
	}

	// 2. Pengujian format underscore (e.g. "cukup_pekat")
	t.Run("Label with underscore", func(t *testing.T) {
		val, err := services.CertaintyValue("cukup_pekat")
		if err != nil || val != 0.8 {
			t.Errorf("CertaintyValue('cukup_pekat') failed, got %v, err %v", val, err)
		}
	})

	// 3. Pengujian input numerik valid
	numericTests := []struct {
		input    string
		expected float64
	}{
		{"0.85", 0.85},
		{"0.0", 0.0},
		{"1.0", 1.0},
		{"0.5", 0.5},
	}

	for _, nt := range numericTests {
		t.Run("Numeric: "+nt.input, func(t *testing.T) {
			val, err := services.CertaintyValue(nt.input)
			if err != nil {
				t.Fatalf("CertaintyValue(%q) returned unexpected error: %v", nt.input, err)
			}
			if math.Abs(val-nt.expected) > 0.001 {
				t.Errorf("CertaintyValue(%q) = %v, expected %v", nt.input, val, nt.expected)
			}
		})
	}

	// 4. Pengujian input numerik di luar batas [0, 1]
	invalidNumerics := []string{"1.5", "-0.1", "2.0"}
	for _, inv := range invalidNumerics {
		t.Run("Invalid numeric: "+inv, func(t *testing.T) {
			_, err := services.CertaintyValue(inv)
			if err == nil {
				t.Errorf("CertaintyValue(%q) expected error for out-of-range numeric, got nil", inv)
			}
		})
	}

	// 5. Pengujian label yang tidak dikenali
	t.Run("Unknown label returns error", func(t *testing.T) {
		_, err := services.CertaintyValue("label_tidak_dikenal_xyz")
		if err == nil {
			t.Error("CertaintyValue expected error for unknown label, got nil")
		}
	})
}
