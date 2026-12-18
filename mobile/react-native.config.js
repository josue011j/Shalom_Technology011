// Módulos que la app NO usa directamente (llegan solo como dependencias
// internas de expo-router) y cuyos codegen C++ rompen el build en Windows por
// la longitud de rutas (límite de 260 caracteres). Se excluyen del
// autolinking nativo para poder generar el APK.
module.exports = {
  dependencies: {
    'react-native-gesture-handler': {
      platforms: { android: null, ios: null },
    },
    'react-native-reanimated': {
      platforms: { android: null, ios: null },
    },
    'react-native-worklets': {
      platforms: { android: null, ios: null },
    },
  },
};
