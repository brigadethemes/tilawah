# The web app calls these methods by name through window.TilawahAndroid.
-keepclassmembers class com.brigadethemes.tilawah.TilawahBridge { @android.webkit.JavascriptInterface <methods>; }
-keepattributes JavascriptInterface

# Google sign-in through Credential Manager (classes created by reflection).
-keep class androidx.credentials.playservices.** { *; }
-keep class com.google.android.libraries.identity.googleid.** { *; }
-dontwarn com.google.android.libraries.identity.googleid.**

# Keep line numbers in crash reports, but hide source file names.
-keepattributes SourceFile,LineNumberTable
-renamesourcefileattribute SourceFile
