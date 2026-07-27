@rem Gradle startup script for Windows.
@rem Run 'gradle wrapper' once (with network access) to regenerate
@rem gradle/wrapper/gradle-wrapper.jar if it is missing from this checkout.
@echo off
set DIRNAME=%~dp0
set APP_HOME=%DIRNAME%
set CLASSPATH=%APP_HOME%gradle\wrapper\gradle-wrapper.jar
java -Xmx64m -Xms64m -classpath "%CLASSPATH%" org.gradle.wrapper.GradleWrapperMain %*
