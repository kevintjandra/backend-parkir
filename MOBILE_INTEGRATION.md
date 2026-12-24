# 📱 Mobile Integration Guide

Panduan untuk mengintegrasikan Backend API dengan Aplikasi Mobile (React Native/Expo)

## 🔗 API Configuration

### Base Setup
```javascript
// config/api.js
import axios from 'axios';

const API_URL = 'http://localhost:8000/api'; // Development
// const API_URL = 'http://192.168.1.100:8000/api'; // Local Network
// const API_URL = 'https://api.parkir.com/api'; // Production

const api = axios.create({
  baseURL: API_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 10000,
});

export default api;
```

### Add Token Interceptor
```javascript
// config/api.js (continued)
import AsyncStorage from '@react-native-async-storage/async-storage';

// Request interceptor - inject token
api.interceptors.request.use(
  async (config) => {
    const token = await AsyncStorage.getItem('token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor - handle errors
api.interceptors.response.use(
  (response) => response.data,
  async (error) => {
    if (error.response?.status === 401) {
      // Token expired, logout user
      await AsyncStorage.removeItem('token');
      await AsyncStorage.removeItem('user');
      // Navigate to login
    }
    return Promise.reject(error);
  }
);
```

## 🔐 Authentication Service

```javascript
// services/authService.js
import api from '../config/api';
import AsyncStorage from '@react-native-async-storage/async-storage';

export const authService = {
  // Login
  async login(email, password) {
    const response = await api.post('/login', { email, password });
    
    if (response.success) {
      await AsyncStorage.setItem('token', response.data.token);
      await AsyncStorage.setItem('user', JSON.stringify(response.data.user));
    }
    
    return response;
  },

  // Logout
  async logout() {
    await api.post('/logout');
    await AsyncStorage.removeItem('token');
    await AsyncStorage.removeItem('user');
  },

  // Get Profile
  async getProfile() {
    return await api.get('/profile');
  },

  // Check if user is authenticated
  async isAuthenticated() {
    const token = await AsyncStorage.getItem('token');
    return !!token;
  },

  // Get current user
  async getCurrentUser() {
    const user = await AsyncStorage.getItem('user');
    return user ? JSON.parse(user) : null;
  }
};
```

## 🚗 Parking Service

```javascript
// services/parkingService.js
import api from '../config/api';

export const parkingService = {
  // Check-in
  async checkIn(data) {
    return await api.post('/parking/check-in', data);
  },

  // Check-out
  async checkOut(plateNumber, penalty = 0) {
    return await api.post('/parking/check-out', {
      plate_number: plateNumber,
      penalty
    });
  },

  // Get active vehicles
  async getActiveVehicles(search = '', areaId = null) {
    return await api.get('/parking/active', {
      params: { search, area_id: areaId }
    });
  },

  // Get history
  async getHistory(filters = {}) {
    return await api.get('/parking/history', { params: filters });
  },

  // Get transaction detail
  async getTransactionDetail(id) {
    return await api.get(`/parking/${id}`);
  }
};
```

## 💳 Payment Service

```javascript
// services/paymentService.js
import api from '../config/api';

export const paymentService = {
  // Process payment
  async processPayment(transactionId, paymentMethod, amountReceived = null) {
    return await api.post('/payments', {
      transaction_id: transactionId,
      payment_method: paymentMethod,
      amount_received: amountReceived
    });
  },

  // Get payment history
  async getPaymentHistory(filters = {}) {
    return await api.get('/payments', { params: filters });
  }
};
```

## 📊 Dashboard Service

```javascript
// services/dashboardService.js
import api from '../config/api';

export const dashboardService = {
  async getDashboard() {
    return await api.get('/dashboard');
  }
};
```

## 📋 Master Data Services

```javascript
// services/vehicleService.js
export const vehicleService = {
  async getVehicles(search = '') {
    return await api.get('/vehicles', { params: { search } });
  },
  
  async createVehicle(data) {
    return await api.post('/vehicles', data);
  },
  
  async updateVehicle(id, data) {
    return await api.put(`/vehicles/${id}`, data);
  },
  
  async deleteVehicle(id) {
    return await api.delete(`/vehicles/${id}`);
  }
};

// services/tariffService.js
export const tariffService = {
  async getTariffs() {
    return await api.get('/tariffs');
  }
};

// services/parkingAreaService.js
export const parkingAreaService = {
  async getAreas(vehicleType = null) {
    return await api.get('/parking-areas', {
      params: { vehicle_type: vehicleType }
    });
  }
};
```

## 📸 OCR Service

```javascript
// services/ocrService.js
import api from '../config/api';

export const ocrService = {
  async scanPlate(imageUri, confirmedPlate = null) {
    const formData = new FormData();
    
    // Add image file
    formData.append('image', {
      uri: imageUri,
      type: 'image/jpeg',
      name: 'plate.jpg',
    });
    
    // Add confirmed plate if manually corrected
    if (confirmedPlate) {
      formData.append('confirmed_plate', confirmedPlate);
    }

    return await api.post('/ocr/scan', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
  },

  async getOcrLogs() {
    return await api.get('/ocr/logs');
  }
};
```

## 🎯 Usage Examples

### Login Screen
```javascript
import React, { useState } from 'react';
import { View, TextInput, Button, Alert } from 'react-native';
import { authService } from '../services/authService';

export default function LoginScreen({ navigation }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);

  const handleLogin = async () => {
    try {
      setLoading(true);
      const response = await authService.login(email, password);
      
      if (response.success) {
        navigation.replace('Dashboard');
      }
    } catch (error) {
      Alert.alert('Error', error.response?.data?.message || 'Login failed');
    } finally {
      setLoading(false);
    }
  };

  return (
    <View>
      <TextInput
        placeholder="Email"
        value={email}
        onChangeText={setEmail}
        autoCapitalize="none"
      />
      <TextInput
        placeholder="Password"
        value={password}
        onChangeText={setPassword}
        secureTextEntry
      />
      <Button
        title="Login"
        onPress={handleLogin}
        disabled={loading}
      />
    </View>
  );
}
```

### Check-in Screen
```javascript
import React, { useState, useEffect } from 'react';
import { View, Button, Picker, Alert } from 'react-native';
import { parkingService } from '../services/parkingService';
import { parkingAreaService } from '../services/parkingAreaService';

export default function CheckInScreen({ route, navigation }) {
  const { plateNumber } = route.params; // From OCR or manual input
  const [vehicleType, setVehicleType] = useState('motor');
  const [areaId, setAreaId] = useState(null);
  const [areas, setAreas] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    loadAreas();
  }, [vehicleType]);

  const loadAreas = async () => {
    try {
      const response = await parkingAreaService.getAreas(vehicleType);
      if (response.success) {
        setAreas(response.data);
        if (response.data.length > 0) {
          setAreaId(response.data[0].id);
        }
      }
    } catch (error) {
      console.error(error);
    }
  };

  const handleCheckIn = async () => {
    try {
      setLoading(true);
      const response = await parkingService.checkIn({
        plate_number: plateNumber,
        vehicle_type: vehicleType,
        area_id: areaId,
      });

      if (response.success) {
        Alert.alert('Success', 'Check-in berhasil', [
          { text: 'OK', onPress: () => navigation.goBack() }
        ]);
      }
    } catch (error) {
      Alert.alert('Error', error.response?.data?.message || 'Check-in failed');
    } finally {
      setLoading(false);
    }
  };

  return (
    <View>
      <Picker
        selectedValue={vehicleType}
        onValueChange={setVehicleType}
      >
        <Picker.Item label="Motor" value="motor" />
        <Picker.Item label="Mobil" value="mobil" />
        <Picker.Item label="Bus" value="bus" />
        <Picker.Item label="Truk" value="truk" />
      </Picker>

      <Picker
        selectedValue={areaId}
        onValueChange={setAreaId}
      >
        {areas.map(area => (
          <Picker.Item
            key={area.id}
            label={`${area.area_name} (${area.available}/${area.capacity})`}
            value={area.id}
            enabled={!area.is_full}
          />
        ))}
      </Picker>

      <Button
        title="Check-in"
        onPress={handleCheckIn}
        disabled={loading || !areaId}
      />
    </View>
  );
}
```

### Camera/OCR Screen
```javascript
import React, { useState } from 'react';
import { View, Button, Image, TextInput, Alert } from 'react-native';
import { Camera } from 'expo-camera';
import { ocrService } from '../services/ocrService';

export default function ScanPlateScreen({ navigation }) {
  const [hasPermission, setHasPermission] = useState(null);
  const [camera, setCamera] = useState(null);
  const [photo, setPhoto] = useState(null);
  const [detectedPlate, setDetectedPlate] = useState('');
  const [loading, setLoading] = useState(false);

  const takePicture = async () => {
    if (camera) {
      const photo = await camera.takePictureAsync();
      setPhoto(photo);
      await scanPlate(photo.uri);
    }
  };

  const scanPlate = async (imageUri) => {
    try {
      setLoading(true);
      const response = await ocrService.scanPlate(imageUri);
      
      if (response.success) {
        setDetectedPlate(response.data.detected_plate || '');
      }
    } catch (error) {
      console.error(error);
      Alert.alert('Error', 'OCR scan failed. Please input manually.');
    } finally {
      setLoading(false);
    }
  };

  const confirmPlate = () => {
    if (detectedPlate) {
      navigation.navigate('CheckIn', { plateNumber: detectedPlate });
    } else {
      Alert.alert('Error', 'Please enter plate number');
    }
  };

  return (
    <View style={{ flex: 1 }}>
      {!photo ? (
        <Camera
          ref={ref => setCamera(ref)}
          style={{ flex: 1 }}
        >
          <Button title="Take Picture" onPress={takePicture} />
        </Camera>
      ) : (
        <View>
          <Image source={{ uri: photo.uri }} style={{ width: '100%', height: 300 }} />
          <TextInput
            placeholder="Plate Number"
            value={detectedPlate}
            onChangeText={setDetectedPlate}
          />
          <Button title="Confirm & Check-in" onPress={confirmPlate} />
          <Button title="Retake" onPress={() => setPhoto(null)} />
        </View>
      )}
    </View>
  );
}
```

## ⚠️ Important Notes

### Network Configuration

**For Testing on Real Device:**
1. Find your computer's local IP:
   ```bash
   # Windows
   ipconfig
   # Look for IPv4 Address (e.g., 192.168.1.100)
   ```

2. Update API_URL in mobile app:
   ```javascript
   const API_URL = 'http://192.168.1.100:8000/api';
   ```

3. Make sure both devices are on same network

### Error Handling

Always handle errors properly:
```javascript
try {
  const response = await api.get('/endpoint');
  // Handle success
} catch (error) {
  if (error.response) {
    // Server responded with error
    console.log(error.response.data.message);
  } else if (error.request) {
    // No response received
    console.log('Network error');
  } else {
    // Other errors
    console.log(error.message);
  }
}
```

### Loading States

Always show loading indicators:
```javascript
const [loading, setLoading] = useState(false);

const fetchData = async () => {
  setLoading(true);
  try {
    // API call
  } finally {
    setLoading(false);
  }
};
```

## 📦 Required Packages

```bash
# Core
npm install axios
npm install @react-native-async-storage/async-storage

# Navigation
npm install @react-navigation/native
npm install @react-navigation/stack

# Camera (for OCR)
expo install expo-camera

# Optional
npm install react-native-picker-select
```

## ✅ Integration Checklist

- [ ] Setup axios instance with base URL
- [ ] Implement request/response interceptors
- [ ] Create all service files
- [ ] Implement authentication flow
- [ ] Handle token storage
- [ ] Handle loading states
- [ ] Handle error states
- [ ] Test all API endpoints
- [ ] Implement navigation
- [ ] Test on real device

---

**Ready to build! 🚀**

Refer to `README_PARKIR.md` for complete API documentation.
