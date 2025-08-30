#!/bin/bash

echo "🚀 Enviando código a GitHub (rama release con force push)..."
echo ""

# Probar conexión SSH
echo "🔍 Probando conexión SSH con GitHub..."
if ssh -T git@github.com 2>&1 | grep -q "successfully authenticated"; then
    echo "✅ Conexión SSH exitosa"
    echo ""
    
    # Verificar rama actual
    CURRENT_BRANCH=$(git branch --show-current)
    echo "📍 Rama actual: $CURRENT_BRANCH"
    
    # Hacer force push a la rama release
    echo "⚠️  Haciendo FORCE PUSH a la rama release..."
    echo "   Esto sobrescribirá el contenido existente en GitHub"
    
    git push -f -u origin release
    
    if [ $? -eq 0 ]; then
        echo ""
        echo "🎉 ¡Código enviado exitosamente a GitHub!"
        echo "📍 Repositorio: https://github.com/Yansel93/LucerumRx_API"
        echo "🌿 Rama: release (SOBRESCRITA)"
        echo ""
        echo "📋 Resumen:"
        echo "- ✅ Repositorio Git inicializado"
        echo "- ✅ Primer commit realizado (994 archivos)"
        echo "- ✅ Remote GitHub configurado"
        echo "- ✅ Rama 'release' actualizada con FORCE PUSH"
        echo "- ✅ Código actual subido reemplazando el anterior"
    else
        echo "❌ Error al hacer push. Verifica los permisos del repositorio."
    fi
else
    echo "❌ Error de conexión SSH"
    echo ""
    echo "Asegúrate de:"
    echo "1. Haber agregado la clave SSH a GitHub"
    echo "2. Que el repositorio exista y tengas permisos de escritura"
    echo ""
    echo "📋 Para agregar la clave SSH:"
    echo "1. Ve a: https://github.com/settings/ssh"
    echo "2. Click 'New SSH key'"
    echo "3. Title: 'LucerumRx Server'"
    echo "4. Pega esta clave:"
    echo ""
    cat ~/.ssh/id_ed25519_lucerumrx.pub
fi
