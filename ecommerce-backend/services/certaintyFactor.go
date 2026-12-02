package services

import "math"

type Factor struct {
	Value  float64 //cf_user
	Weight float64 //cf_rule
}

// COMBINE CERTAINTY FACTOR
func CombineCF(factors []Factor) float64 {
	cf := 0.0

	for _, f := range factors {
		cfUser := clamp(f.Value, 0, 1)
		cfRule := clamp(f.Weight, 0, 1)

		cfEvidence := cfUser * cfRule
		cf = cf + cfEvidence*(1-cf)
	}

	return round2(cf)
}

// NORMALIZATION
func Normalize(value, max float64) float64 {
	if max <= 0 {
		return 0
	}

	return round2(clamp(value/max, 0,1))
}

func round2(x float64) float64 {
	return math.Round(x*100) / 100
}

// CLAMP HELPER
func clamp(x, min, max float64) float64 {
	if x < min {
		return min
	}
	if x > max {
		return max
	}
	return x
}
