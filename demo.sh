#!/bin/bash

# PHP System Architecture - API Demo Script
# This script demonstrates the complete API functionality

echo "=================================================="
echo "PHP System Architecture - API Demo"
echo "=================================================="
echo ""

BASE_URL="http://localhost:8000"

echo "1. Creating Order #1..."
ORDER1=$(curl -s -X POST $BASE_URL/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","amount":99.99}')
echo "$ORDER1" | python3 -m json.tool 2>/dev/null || echo "$ORDER1"
ORDER1_ID=$(echo "$ORDER1" | grep -o '"id":"[^"]*"' | cut -d'"' -f4)
echo ""

echo "2. Creating Order #2..."
ORDER2=$(curl -s -X POST $BASE_URL/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"jane@example.com","amount":149.99}')
echo "$ORDER2" | python3 -m json.tool 2>/dev/null || echo "$ORDER2"
ORDER2_ID=$(echo "$ORDER2" | grep -o '"id":"[^"]*"' | cut -d'"' -f4)
echo ""

echo "3. Creating Order #3..."
ORDER3=$(curl -s -X POST $BASE_URL/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","amount":249.99}')
echo "$ORDER3" | python3 -m json.tool 2>/dev/null || echo "$ORDER3"
ORDER3_ID=$(echo "$ORDER3" | grep -o '"id":"[^"]*"' | cut -d'"' -f4)
echo ""

echo "4. Listing all orders..."
curl -s $BASE_URL/orders | python3 -m json.tool 2>/dev/null || curl -s $BASE_URL/orders
echo ""

echo "5. Getting specific order ($ORDER1_ID)..."
curl -s $BASE_URL/orders/$ORDER1_ID | python3 -m json.tool 2>/dev/null || curl -s $BASE_URL/orders/$ORDER1_ID
echo ""

echo "6. Confirming order ($ORDER1_ID)..."
curl -s -X POST $BASE_URL/orders/$ORDER1_ID/confirm | python3 -m json.tool 2>/dev/null || curl -s -X POST $BASE_URL/orders/$ORDER1_ID/confirm
echo ""

echo "7. Cancelling order ($ORDER2_ID)..."
curl -s -X POST $BASE_URL/orders/$ORDER2_ID/cancel | python3 -m json.tool 2>/dev/null || curl -s -X POST $BASE_URL/orders/$ORDER2_ID/cancel
echo ""

echo "8. Getting revenue statistics..."
curl -s $BASE_URL/stats/revenue | python3 -m json.tool 2>/dev/null || curl -s $BASE_URL/stats/revenue
echo ""

echo "9. Testing error handling - invalid email..."
curl -s -X POST $BASE_URL/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"invalid-email","amount":99.99}' | python3 -m json.tool 2>/dev/null || curl -s -X POST $BASE_URL/orders/create -H "Content-Type: application/json" -d '{"email":"invalid-email","amount":99.99}'
echo ""

echo "10. Testing error handling - negative amount..."
curl -s -X POST $BASE_URL/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","amount":-50}' | python3 -m json.tool 2>/dev/null || curl -s -X POST $BASE_URL/orders/create -H "Content-Type: application/json" -d '{"email":"test@example.com","amount":-50}'
echo ""

echo "11. Testing 404 - non-existent order..."
curl -s $BASE_URL/orders/DOES-NOT-EXIST | python3 -m json.tool 2>/dev/null || curl -s $BASE_URL/orders/DOES-NOT-EXIST
echo ""

echo "=================================================="
echo "Demo completed!"
echo "=================================================="
